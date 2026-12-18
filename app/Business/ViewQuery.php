<?php

namespace App\Business;

use App\Infrastructure\BusinessDatabase\BusinessSession;
use Illuminate\Support\Facades\Gate;
use LogicException;

final class ViewQuery
{
    private ?ViewPage $page = null;

    private ?BusinessSession $scope = null;

    private function __clone() {}

    private function __construct(public readonly View $view, public readonly Criteria $criteria, private readonly ViewRepository $plan) {}

    public static function page(View $view, Criteria $criteria = new Criteria): ViewPage
    {
        $request = new self($view, $criteria, new ViewRepository($view, $criteria));
        Gate::authorize('business', [$view->permission(), $request]);

        return $request->page ?? throw new LogicException('Missing verified result.');
    }

    /** @internal Called only inside BusinessAccess after evidence validation. */
    public function execute(BusinessSession $session): void
    {
        if ($this->page || $this->scope) {
            throw new LogicException('Used read scope.');
        }
        $this->scope = $session;
        try {
            $this->page = $session->read($this);
        } finally {
            $this->scope = null;
        }
    }

    public function consume(BusinessSession $session): ViewRepository
    {
        if ($this->scope !== $session) {
            throw new LogicException('Invalid read scope.');
        }
        $this->scope = null;

        return $this->plan;
    }

    public function __serialize(): array
    {
        throw new LogicException('Transient read scope.');
    }

    public function __unserialize(array $data): void
    {
        throw new LogicException('Transient read scope.');
    }
}
