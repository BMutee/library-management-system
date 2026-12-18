<?php

namespace Tests\Rehearsal;

use App\Business\BusinessCommand;
use App\Business\Procedure as P;
use App\BusinessIdentity\CredentialReference as Ref;
use App\Infrastructure\BusinessDatabase as B;
use App\Models\StaffBinding;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProcedureWriteTest extends TestCase
{
    use RefreshDatabase;

    private const HOME = 'D:/LibraCoreIntegration/';

    private array $users = [];

    private array $log = [];

    protected function setUp(): void
    {
        parent::setUp();
        if (getenv('LIBRARY_DB_TEST_OPT_IN') !== 'phase023') {
            $this->markTestSkipped('Explicit isolated integration required.');
        }
        app(B\BusinessDatabaseConfig::class)->validate();
        $this->assertSame(':memory:', app('db')->connection()->getDatabaseName());
    }

    private function login(Ref $ref): void
    {
        if (! isset($this->users[$ref->name])) {
            $user = User::factory()->create();
            StaffBinding::forceCreate(['user_id' => $user->id, 'credential_ref' => $ref->value, 'staff_id' => $ref->expectedStaffId(),
                'expected_role' => $ref->identity()->role(), 'status' => 'active']);
            $this->users[$ref->name] = $user;
        }
        $this->actingAs($this->users[$ref->name]);
    }

    private function write(Ref $ref, P $p, array $args, ?string $failure = null, string $suffix = ''): array
    {
        $this->login($ref);
        $id = 'LC026-'.$ref->name.'-'.$p->name.$suffix;
        $this->assertArrayNotHasKey($id, $this->log);
        $item = ['actor' => $ref->expectedStaffId(), 'role' => $ref->identity()->role(), 'procedure' => $p->value];
        try {
            $result = BusinessCommand::run($p, $args + ['reference' => $id]);
            $row = $result->rows[0];
            $item += ['row' => $row, 'ms' => $result->milliseconds];
            $this->assertNull($failure);
        } catch (B\BusinessDatabaseException $e) {
            $item += ['diagnostics' => $e->diagnostics(), 'reason' => $e->reason->name, 'rollback' => $e->confirmedRollback()];
            $this->assertNotNull($failure, $id.' '.json_encode($item));
            $this->assertSame($failure, $e->diagnostics()[0], $id);
            $this->assertTrue($e->confirmedRollback());
            $row = [];
        } finally {
            $this->log[$id] = $item;
            file_put_contents(self::HOME.'writes026.json', json_encode($this->log, JSON_THROW_ON_ERROR));
        }

        return $row;
    }

    public function test_one_shot(): void
    {
        if (getenv('LC026_MUTATE') !== 'LC026') {
            $this->markTestSkipped('Requires new reviewed fixtures.');
        }
        $file = self::HOME.'fixture026.json';
        $this->assertSame('f9400c593aebce7a5914bfdf3d70c05099021034a71e9357e0a709dc33ec6493', hash_file('sha256', $file));
        $f = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        $this->assertFileDoesNotExist(self::HOME.'writes026.json');
        fclose(fopen(self::HOME.'writes026.json', 'x'));
        $policy = $this->write(Ref::Admin, P::CreateBorrowingPolicy, ['type_id' => $f['type'], 'expected_version' => 1, 'max_open_loans' => 4, 'loan_days' => 14, 'max_renewals' => 2, 'hold_hours' => 24, 'daily_rate' => '2.50', 'fine_cap' => '6.00']);
        $this->assertSame('1', $policy['version_no']);
        foreach ([Ref::Admin, Ref::Librarian] as $i => $ref) {
            $member = $this->write($ref, P::RegisterMember, ['type_id' => $f['type'], 'linked_user_id' => null, 'card_number' => 'LC026-card'.$i, 'display_name' => 'LC026 Test '.$i, 'email' => null, 'phone' => null, 'valid_from' => gmdate('Y-m-d\T00:00:00.000000\Z', time() - 86400), 'valid_until' => gmdate('Y-m-d\T00:00:00.000000\Z', time() + 86400 * 20)]);
            $this->assertFalse($this->write($ref, P::SuspendMember, $member)['is_active']);
            $this->assertTrue($this->write($ref, P::ReactivateMember, $member)['is_active']);
            $loan = $this->write($ref, P::IssueBook, $member + ['copy_id' => $f['issue'.$i][1], 'branch_id' => '1']);
            $this->assertSame($policy['borrowing_policy_id'], $loan['borrowing_policy_id']);
            $renew = $this->write($ref, P::RenewLoan, ['loan_id' => $loan['loan_id']]);
            $this->assertSame($loan['due_at'], $renew['previous_due_at']);
            $hold = $this->write($ref, P::CreateReservation, $member + ['edition_id' => $f['hold'.$i][0], 'branch_id' => '1']);
            $this->assertSame('ready', $hold['status']);
            $this->assertSame('cancelled', $this->write($ref, P::CancelReservation, ['reservation_id' => $hold['reservation_id']])['status']);
            $this->assertSame('1', $this->write($ref, P::AllocateReservation, ['edition_id' => $f['allocate'.$i][0], 'branch_id' => '1'])['allocated_holds']);
            $this->assertSame('1', $this->write($ref, P::ExpireReservations, ['edition_id' => $f['expire'.$i][0], 'branch_id' => '1'])['released_holds']);
            $return = $this->write($ref, P::ReturnBook, ['loan_id' => $f['loan'.$i], 'branch_id' => '1']);
            $this->assertSame('6.00', $return['assessed_amount']);
            $payer = $i === 0 ? Ref::Admin : Ref::Finance;
            $pay = ['member_id' => $f['member'.$i], 'fine_id' => $return['fine_id'], 'amount' => '1.25', 'method' => 'cash', 'receipt' => 'LC026-receipt'.$i];
            $paid = $this->write($payer, P::RecordPayment, $pay);
            $this->assertSame('4.75', $paid['remaining_balance']);
            $this->assertFalse($paid['replayed']);
            if ($i === 1) {
                $repeat = $this->write($payer, P::RecordPayment, $pay, null, '-replay');
                $this->assertTrue($repeat['replayed']);
                $this->assertSame($paid['payment_id'], $repeat['payment_id']);
                $this->write($payer, P::RecordPayment, ['amount' => '4.76', 'receipt' => 'LC026-over'] + $pay, '45017', '-over');
                $this->write($payer, P::RecordPayment, ['amount' => '1.26'] + $pay, '45018', '-conflict');
                $this->write($ref, P::ReturnBook, ['loan_id' => $f['loan'.$i], 'branch_id' => '1'], '45009', '-closed');
                $this->write($ref, P::RenewLoan, ['loan_id' => '18446744073709551615'], '45021', '-missing');
                $this->write($ref, P::RegisterMember, ['type_id' => $f['type'], 'linked_user_id' => null, 'card_number' => 'LC026-invalid', 'display_name' => 'LC026 Invalid', 'email' => null, 'phone' => null, 'valid_from' => '2000-01-01T00:00:00.000000Z', 'valid_until' => '2001-01-01T00:00:00.000000Z'], '45023', '-expired');
            }
            $catalog = $i === 0 ? Ref::Admin : Ref::Catalog;
            $edition = ['edition_id' => null, 'book_id' => $f['book'], 'publisher_id' => null, 'language_id' => '1', 'title' => 'LC026 edition '.$i, 'edition_statement' => null, 'isbn' => null, 'year' => 2026];
            $this->write($catalog, P::SaveBookEdition, $edition);
            if ($i === 1) {
                $this->write($catalog, P::SaveBookEdition, ['publisher_id' => '18446744073709551615'] + $edition, '23000', '-fk');
            }
            $this->assertSame('repair', $this->write($catalog, P::UpdateCopyCondition, ['copy_id' => $f['condition'.$i][1], 'new_condition' => 'repair'])['service_state']);
            $this->assertSame('2', $this->write($catalog, P::TransferBookCopy, ['copy_id' => $f['transfer'.$i][1], 'source_branch_id' => '1', 'destination_branch_id' => '2', 'destination_shelf' => 'S'])['branch_id']);
        }
    }
}
