export type Locale = 'en' | 'fa' | 'ps';

type TranslationCatalog = Record<string, string>;

const translations: Record<Exclude<Locale, 'en'>, TranslationCatalog> = {
    fa: {
        Language: 'زبان',
        'Library, thoughtfully managed': 'کتابخانه‌ای با مدیریت سنجیده',
        Features: 'امکانات',
        'Open dashboard': 'باز کردن پیشخوان',
        'Staff sign in': 'ورود کارکنان',
        'LIBRARY MANAGEMENT SYSTEM': 'سامانه مدیریت کتابخانه',
        'Make room for good stories.': 'برای داستان‌های خوب جا باز کنید.',
        'Manage your catalog, members, loans, and reservations in one place.':
            'فهرست کتاب‌ها، اعضا، امانت‌ها و رزروها را در یک جا مدیریت کنید.',
        'Explore the project': 'مشاهده پروژه',
        'Your library runs locally on SQLite. Create the first staff account in the server terminal with':
            'کتابخانه شما به‌صورت محلی با SQLite اجرا می‌شود. نخستین حساب کارمند را در ترمینال سرور با این دستور بسازید:',
        'Review your existing catalog and member records before relying on them.':
            'پیش از اتکا به اطلاعات، فهرست کتاب‌ها و اعضای موجود را بررسی کنید.',
        'Library management workspace illustration':
            'نمای فضای مدیریت کتابخانه',
        'A little library, well organized': 'کتابخانه‌ای کوچک و منظم',
        'Your local workspace': 'فضای کاری محلی شما',
        'SQLite database': 'پایگاه داده SQLite',
        'Stories find their people.': 'داستان‌ها مخاطبان خود را پیدا می‌کنند.',
        Catalog: 'فهرست کتاب‌ها',
        'Titles and inventory in one place.': 'عنوان‌ها و موجودی در یک جا.',
        Circulation: 'امانت و گردش کتاب',
        'Loans, returns, and fair queues.': 'امانت، بازگشت و صف منصفانه.',
        'Ready to personalize': 'آمادهٔ شخصی‌سازی',
        'Your community': 'جامعهٔ شما',
        'Members, made simple': 'مدیریت سادهٔ اعضا',
        'THE EVERYDAY ESSENTIALS': 'امکانات روزمره',
        'Less time searching. More time sharing.':
            'زمان کمتر برای جست‌وجو؛ زمان بیشتر برای مطالعه.',
        'A focused set of tools for the rhythms of a community library—without an external database service.':
            'ابزارهای ضروری برای کارهای روزمرهٔ یک کتابخانهٔ اجتماعی، بدون نیاز به پایگاه دادهٔ خارجی.',
        'A thoughtful catalog': 'فهرست کتاب‌های منظم',
        'Find titles quickly, keep inventory current, and see what is available at a glance.':
            'عنوان‌ها را سریع پیدا کنید، موجودی را به‌روز نگه دارید و کتاب‌های در دسترس را ببینید.',
        'Member records': 'پروندهٔ اعضا',
        'Keep a simple directory of your community and manage member status in one place.':
            'فهرستی ساده از اعضای جامعه داشته باشید و وضعیت آن‌ها را یک‌جا مدیریت کنید.',
        'Circulation made clear': 'امانت‌دهی شفاف',
        'Issue and return books, spot overdue items, and work through reservations in order.':
            'کتاب‌ها را امانت دهید و پس بگیرید، دیرکردها را ببینید و رزروها را به‌ترتیب انجام دهید.',
        'Manage your library in one place.':
            'کتابخانه‌تان را در یک جا مدیریت کنید.',
        'Update your library details from Settings.':
            'اطلاعات کتابخانه را از بخش تنظیمات به‌روز کنید.',
        'Your library at a glance': 'نمای کلی کتابخانهٔ شما',
        'Welcome to {name}': 'به {name} خوش آمدید',
        'Keep your collection moving and your community connected.':
            'مجموعهٔ کتابخانه را پویا و اعضای جامعه را همراه نگه دارید.',
        'Register a member': 'ثبت عضو',
        Titles: 'عنوان‌ها',
        Members: 'اعضا',
        'Active loans': 'امانت‌های فعال',
        'Overdue loans': 'امانت‌های دیرکرددار',
        Reservations: 'رزروها',
        'Needs a little attention': 'نیازمند پیگیری',
        'Overdue loans to follow up on.': 'امانت‌های دیرکرددار را پیگیری کنید.',
        'View all loans': 'مشاهدهٔ همهٔ امانت‌ها',
        'All caught up': 'همه‌چیز به‌روز است',
        'There are no overdue loans to follow up on.':
            'امانت دیرکردداری برای پیگیری وجود ندارد.',
        Book: 'کتاب',
        Member: 'عضو',
        'Due date': 'تاریخ بازگشت',
        Collection: 'مجموعه',
        'Book catalog': 'فهرست کتاب‌ها',
        'Manage titles and available copies.':
            'عنوان‌ها و نسخه‌های موجود را مدیریت کنید.',
        'Add a title': 'افزودن کتاب',
        Title: 'عنوان',
        Author: 'نویسنده',
        'ISBN / inventory code': 'شابک / کد موجودی',
        Category: 'دسته‌بندی',
        'Publication year': 'سال انتشار',
        Copies: 'تعداد نسخه‌ها',
        'Add book': 'افزودن کتاب',
        shown: 'نمایش داده شده',
        Search: 'جست‌وجو',
        'Search title, author, ISBN': 'جست‌وجوی عنوان، نویسنده یا شابک',
        Inventory: 'موجودی',
        ISBN: 'شابک',
        Manage: 'مدیریت',
        'Edit / remove': 'ویرایش / حذف',
        'Save changes': 'ذخیرهٔ تغییرات',
        'ISBN or inventory code': 'شابک یا کد موجودی',
        'Remove book': 'حذف کتاب',
        'No books match this search.': 'کتابی با این جست‌وجو پیدا نشد.',
        Community: 'جامعه',
        'Register members and manage account status.':
            'اعضا را ثبت و وضعیت عضویت را مدیریت کنید.',
        'Email (optional)': 'ایمیل (اختیاری)',
        'Phone (optional)': 'تلفن (اختیاری)',
        'Member directory': 'فهرست اعضا',
        'Search name, number, email': 'جست‌وجوی نام، شماره یا ایمیل',
        Contact: 'راه ارتباطی',
        Status: 'وضعیت',
        Action: 'عملیات',
        active: 'فعال',
        suspended: 'تعلیق‌شده',
        Suspend: 'تعلیق',
        Reactivate: 'فعال‌سازی دوباره',
        'No members match this search.': 'عضوی با این جست‌وجو پیدا نشد.',
        Loans: 'امانت‌ها',
        'Issue books, track due dates, and record returns.':
            'کتاب امانت دهید، تاریخ بازگشت را پیگیری و بازگشت را ثبت کنید.',
        'Issue a book': 'ثبت امانت کتاب',
        'Select an available title': 'یک کتاب موجود انتخاب کنید',
        available: 'موجود',
        'Select a member': 'یک عضو انتخاب کنید',
        'Issue loan': 'ثبت امانت',
        'Loan history': 'سوابق امانت',
        Borrowed: 'تاریخ امانت',
        Due: 'موعد بازگشت',
        Returned: 'بازگشت‌شده',
        Overdue: 'دیرکرد',
        'On loan': 'در امانت',
        'Record return': 'ثبت بازگشت',
        'No loans recorded.': 'امانتی ثبت نشده است.',
        'Queue titles for members and fulfill them in order.':
            'برای اعضا کتاب رزرو کنید و درخواست‌ها را به‌ترتیب انجام دهید.',
        'Add to the queue': 'افزودن به صف رزرو',
        'Select a title': 'یک کتاب انتخاب کنید',
        'Reserve title': 'رزرو کتاب',
        'Reservation queue': 'صف رزرو',
        Reserved: 'تاریخ رزرو',
        queued: 'در صف',
        fulfilled: 'انجام‌شده',
        cancelled: 'لغوشده',
        'Fulfill & issue': 'انجام و امانت',
        Cancel: 'لغو',
        'No reservations recorded.': 'رزروی ثبت نشده است.',
        Platform: 'بخش‌ها',
        'Library home': 'صفحهٔ اصلی کتابخانه',
        Settings: 'تنظیمات',
        'Profile settings': 'تنظیمات حساب',
        'Log out': 'خروج',
        Profile: 'حساب کاربری',
        Security: 'امنیت',
        Appearance: 'نمایش',
        'Library settings': 'تنظیمات کتابخانه',
        'Manage your profile and account settings': 'مدیریت حساب و اطلاعات شخصی',
        'Library profile': 'مشخصات کتابخانه',
        'Manage your library details and lending rules.':
            'اطلاعات کتابخانه و قوانین امانت را مدیریت کنید.',
        'Library name': 'نام کتابخانه',
        'Welcome message': 'پیام خوش‌آمدگویی',
        'Contact email': 'ایمیل تماس',
        Phone: 'تلفن',
        Address: 'نشانی',
        'Library logo': 'نشان کتابخانه',
        'Upload a logo': 'بارگذاری نشان',
        'Remove current logo': 'حذف نشان فعلی',
        'Recommended: square image, up to 2 MB.':
            'تصویر مربعی، حداکثر ۲ مگابایت پیشنهاد می‌شود.',
        'Lending rules': 'قوانین امانت',
        'Loan period (days)': 'مدت امانت (روز)',
        'Maximum active loans per member': 'حداکثر امانت فعال برای هر عضو',
        'These rules apply to new loans and reservation fulfillment.':
            'این قوانین برای امانت‌های جدید و انجام رزروها اعمال می‌شوند.',
        'Save settings': 'ذخیرهٔ تنظیمات',
        'Settings saved.': 'تنظیمات ذخیره شد.',
        'Use 1 to 60 days.': 'بین ۱ تا ۶۰ روز انتخاب کنید.',
        'Use 1 to 50 books per member.':
            'بین ۱ تا ۵۰ کتاب برای هر عضو انتخاب کنید.',
        'Log in': 'ورود',
        'Log in to your account': 'ورود به حساب کاربری',
        'Enter your email and password below to log in':
            'برای ورود، ایمیل و گذرواژهٔ خود را وارد کنید',
        'Email address': 'نشانی ایمیل',
        Email: 'ایمیل',
        Password: 'گذرواژه',
        'Forgot your password?': 'گذرواژه را فراموش کرده‌اید؟',
        Dashboard: 'پیشخوان',
        'Register member': 'ثبت عضو',
        'Edit member': 'ویرایش عضو',
        'Total copies': 'تعداد کل نسخه‌ها',
        'Remove "{title}" from the catalog?':
            'آیا می‌خواهید «{title}» را از فهرست حذف کنید؟',
        Loading: 'در حال بارگذاری',
        Breadcrumb: 'مسیر راهنما',
        More: 'بیشتر',
        'Displays the mobile sidebar.':
            'نوار کناری نسخهٔ موبایل را نمایش می‌دهد.',
        'Remember me': 'مرا به خاطر بسپار',
        'Forgot password': 'فراموشی گذرواژه',
        'Enter your email to receive a password reset link':
            'برای دریافت پیوند بازنشانی گذرواژه، ایمیل خود را وارد کنید',
        'Email password reset link': 'ارسال پیوند بازنشانی گذرواژه',
        'Or, return to': 'یا بازگشت به',
        'log in': 'ورود',
        'Reset password': 'بازنشانی گذرواژه',
        'Please enter your new password below': 'گذرواژهٔ جدید خود را وارد کنید',
        'Confirm password': 'تأیید گذرواژه',
        'Confirm your password': 'گذرواژهٔ خود را تأیید کنید',
        'This is a secure area of the application. Please confirm your password before continuing.':
            'این بخش امن برنامه است. پیش از ادامه گذرواژهٔ خود را تأیید کنید.',
        'Confirm with passkey': 'تأیید با کلید عبور',
        'Confirming...': 'در حال تأیید...',
        'Or confirm with password': 'یا با گذرواژه تأیید کنید',
        'Email verification': 'تأیید ایمیل',
        'Please verify your email address by clicking on the link we just emailed to you.':
            'برای تأیید ایمیل، روی پیوندی که برایتان فرستادیم کلیک کنید.',
        'A new verification link has been sent to the email address you provided during registration.':
            'پیوند تازهٔ تأیید به نشانی ایمیلی که هنگام ثبت‌نام وارد کردید فرستاده شد.',
        'Resend verification email': 'ارسال دوبارهٔ ایمیل تأیید',
        'Two-factor authentication': 'تأیید دومرحله‌ای',
        'Recovery code': 'کد بازیابی',
        'Please confirm access to your account by entering one of your emergency recovery codes.':
            'برای تأیید دسترسی، یکی از کدهای اضطراری بازیابی را وارد کنید.',
        'login using an authentication code': 'ورود با کد تأیید',
        'Authentication code': 'کد تأیید',
        'Enter the authentication code provided by your authenticator application.':
            'کد ارائه‌شده در برنامهٔ تأیید هویت خود را وارد کنید.',
        'login using a recovery code': 'ورود با کد بازیابی',
        'Enter recovery code': 'کد بازیابی را وارد کنید',
        Continue: 'ادامه',
        'or you can': 'یا می‌توانید',
        'Update your name and email address':
            'نام و نشانی ایمیل خود را تغییر دهید',
        Name: 'نام',
        'Full name': 'نام کامل',
        'Your email address is unverified.': 'نشانی ایمیل شما تأیید نشده است.',
        'Click here to re-send the verification email.':
            'برای ارسال دوبارهٔ ایمیل تأیید کلیک کنید.',
        'A new verification link has been sent to your email address.':
            'پیوند تازهٔ تأیید به ایمیل شما فرستاده شد.',
        Save: 'ذخیره',
        'Security settings': 'تنظیمات امنیت',
        'Update password': 'تغییر گذرواژه',
        'Ensure your account is using a long, random password to stay secure':
            'برای امنیت بیشتر از گذرواژه‌ای طولانی و تصادفی استفاده کنید',
        'Current password': 'گذرواژهٔ فعلی',
        'New password': 'گذرواژهٔ جدید',
        'Appearance settings': 'تنظیمات نمایش',
        'Update the appearance settings for your account':
            'تنظیمات نمای حساب خود را تغییر دهید',
        Light: 'روشن',
        Dark: 'تاریک',
        System: 'سیستم',
        'Delete account': 'حذف حساب',
        'Delete your account and all of its resources':
            'حساب و همهٔ اطلاعات آن را حذف کنید',
        Warning: 'هشدار',
        'Please proceed with caution, this cannot be undone.':
            'با احتیاط ادامه دهید؛ این کار برگشت‌پذیر نیست.',
        'Are you sure you want to delete your account?':
            'آیا مطمئن هستید که می‌خواهید حساب خود را حذف کنید؟',
        'Once your account is deleted, all of its resources and data will also be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.':
            'با حذف حساب، همهٔ منابع و اطلاعات آن برای همیشه حذف می‌شوند. برای تأیید، گذرواژهٔ خود را وارد کنید.',
        'No passkeys yet': 'هنوز کلید عبوری ندارید',
        'Add a passkey to sign in without a password':
            'برای ورود بدون گذرواژه یک کلید عبور اضافه کنید',
        Passkeys: 'کلیدهای عبور',
        'Manage your passkeys for passwordless sign-in':
            'کلیدهای عبور برای ورود بدون گذرواژه را مدیریت کنید',
        'Manage your two-factor authentication settings':
            'تنظیمات تأیید دومرحله‌ای را مدیریت کنید',
        'You will be prompted for a secure, random pin during login, which you can retrieve from the TOTP-supported application on your phone.':
            'هنگام ورود از شما کد امنی خواسته می‌شود که در برنامهٔ سازگار با TOTP تلفن خود می‌یابید.',
        'Disable 2FA': 'غیرفعال‌کردن تأیید دومرحله‌ای',
        'When you enable two-factor authentication, you will be prompted for a secure pin during login. This pin can be retrieved from a TOTP-supported application on your phone.':
            'با فعال‌کردن تأیید دومرحله‌ای، هنگام ورود کد امنی از شما خواسته می‌شود. این کد در برنامهٔ سازگار با TOTP تلفن شماست.',
        'Continue setup': 'ادامهٔ راه‌اندازی',
        'Enable 2FA': 'فعال‌کردن تأیید دومرحله‌ای',
        Previous: 'قبلی',
        Next: 'بعدی',
        'Book added to the catalog.': 'کتاب به فهرست افزوده شد.',
        'Book details updated.': 'اطلاعات کتاب به‌روز شد.',
        'Book removed from the catalog.': 'کتاب از فهرست حذف شد.',
        'Member registered.': 'عضو ثبت شد.',
        'Member details updated.': 'اطلاعات عضو به‌روز شد.',
        'Loan issued.': 'امانت ثبت شد.',
        'Book returned.': 'بازگشت کتاب ثبت شد.',
        'Reservation added to the queue.': 'رزرو به صف افزوده شد.',
        'Reservation fulfilled and loan issued.': 'رزرو انجام و امانت ثبت شد.',
        'Reservation cancelled.': 'رزرو لغو شد.',
        'Profile updated.': 'حساب کاربری به‌روز شد.',
        'Password updated.': 'گذرواژه به‌روز شد.',
        'Total copies cannot be lower than the number currently on loan.':
            'تعداد کل نسخه‌ها نمی‌تواند از تعداد امانت‌های فعال کمتر باشد.',
        'Books with loan or reservation history cannot be deleted.':
            'کتاب دارای سابقهٔ امانت یا رزرو قابل حذف نیست.',
        'Suspended members cannot borrow books.':
            'اعضای تعلیق‌شده نمی‌توانند کتاب امانت بگیرند.',
        'Suspended members cannot make reservations.':
            'اعضای تعلیق‌شده نمی‌توانند کتاب رزرو کنند.',
        'No copies of this title are currently available.':
            'در حال حاضر نسخه‌ای از این کتاب موجود نیست.',
        'This title has queued reservations. Fulfill them from the reservations page first.':
            'این کتاب رزرو در صف دارد. ابتدا رزروها را از صفحهٔ رزرو انجام دهید.',
        'This loan has already been returned.':
            'این امانت قبلاً بازگردانده شده است.',
        'This member already has an active reservation for the title.':
            'این عضو از قبل برای این کتاب رزرو فعال دارد.',
        'Only queued reservations can be fulfilled.':
            'فقط رزروهای در صف قابل انجام هستند.',
        'Reservations must be fulfilled in queue order.':
            'رزروها باید به‌ترتیب صف انجام شوند.',
        'No copies are currently available.': 'در حال حاضر نسخه‌ای موجود نیست.',
        'This reservation can no longer be cancelled.':
            'این رزرو دیگر قابل لغو نیست.',
        'This member has reached the active loan limit.':
            'این عضو به سقف امانت فعال خود رسیده است.',
        'Library settings saved.': 'تنظیمات کتابخانه ذخیره شد.',
    },
    ps: {
        Language: 'ژبه',
        'Library, thoughtfully managed': 'کتابتون په ښه توګه اداره کړئ',
        Features: 'ځانګړنې',
        'Open dashboard': 'ډشبورډ پرانیزئ',
        'Staff sign in': 'د کارکوونکو ننوتل',
        'LIBRARY MANAGEMENT SYSTEM': 'د کتابتون د مدیریت سیسټم',
        'Make room for good stories.': 'د ښو کیسو لپاره ځای جوړ کړئ.',
        'Manage your catalog, members, loans, and reservations in one place.':
            'د کتابونو لړ، غړي، پورونه او ریزرفونه په یوه ځای کې اداره کړئ.',
        'Explore the project': 'پروژه وګورئ',
        'Your library runs locally on SQLite. Create the first staff account in the server terminal with':
            'ستاسو کتابتون په SQLite کې په محلي ډول چلېږي. د سرور په ترمینل کې د کارکوونکو لومړی حساب په دې امر جوړ کړئ:',
        'Review your existing catalog and member records before relying on them.':
            'د کارولو مخکې د کتابونو او غړو اوسني معلومات وګورئ.',
        'Library management workspace illustration':
            'د کتابتون د مدیریت کاري چاپېریال انځور',
        'A little library, well organized': 'یو کوچنی او منظم کتابتون',
        'Your local workspace': 'ستاسو محلي کاري ځای',
        'SQLite database': 'د SQLite ډیټابېس',
        'Stories find their people.': 'کیسې خپل لوستونکي مومي.',
        Catalog: 'د کتابونو لړ',
        'Titles and inventory in one place.':
            'سرلیکونه او شته کتابونه په یوه ځای کې.',
        Circulation: 'پور او بېرته سپارل',
        'Loans, returns, and fair queues.': 'پورونه، بېرته سپارل او منظم کتار.',
        'Ready to personalize': 'د شخصي کولو لپاره چمتو',
        'Your community': 'ستاسو ټولنه',
        'Members, made simple': 'د غړو اسانه مدیریت',
        'THE EVERYDAY ESSENTIALS': 'ورځني مهم امکانات',
        'Less time searching. More time sharing.':
            'د لټون لږ وخت، د لوستلو ډېر وخت.',
        'A focused set of tools for the rhythms of a community library—without an external database service.':
            'د ټولنیز کتابتون د ورځنیو چارو لپاره اړین وسایل، بې له بهرنۍ ډیټابېس خدمت څخه.',
        'A thoughtful catalog': 'منظم د کتابونو لړ',
        'Find titles quickly, keep inventory current, and see what is available at a glance.':
            'کتابونه ژر ومومئ، موجودي تازه وساتئ او شته کتابونه په اسانه وګورئ.',
        'Member records': 'د غړو معلومات',
        'Keep a simple directory of your community and manage member status in one place.':
            'د خپلې ټولنې د غړو ساده لړ وساتئ او د هغوی حالت په یوه ځای کې اداره کړئ.',
        'Circulation made clear': 'د پور بهیر روښانه',
        'Issue and return books, spot overdue items, and work through reservations in order.':
            'کتابونه پور او بېرته واخلئ، ناوخته کتابونه ومومئ او ریزرفونه په نوبت ترسره کړئ.',
        'Manage your library in one place.':
            'خپل کتابتون په یوه ځای کې اداره کړئ.',
        'Update your library details from Settings.':
            'د کتابتون معلومات له امستنو تازه کړئ.',
        'Your library at a glance': 'ستاسو د کتابتون لنډه کتنه',
        'Welcome to {name}': 'ښه راغلاست، {name}',
        'Keep your collection moving and your community connected.':
            'خپل کتابونه په جریان کې او د ټولنې غړي له یو بل سره تړلي وساتئ.',
        'Register a member': 'غړی ثبت کړئ',
        Titles: 'سرلیکونه',
        Members: 'غړي',
        'Active loans': 'فعال پورونه',
        'Overdue loans': 'ناوخته پورونه',
        Reservations: 'ریزرفونه',
        'Needs a little attention': 'لږې پاملرنې ته اړتیا لري',
        'Overdue loans to follow up on.': 'ناوخته پورونه وڅارئ.',
        'View all loans': 'ټول پورونه وګورئ',
        'All caught up': 'ټول کارونه سم دي',
        'There are no overdue loans to follow up on.':
            'د څارلو لپاره ناوخته پور نشته.',
        Book: 'کتاب',
        Member: 'غړی',
        'Due date': 'د بېرته سپارلو نېټه',
        Collection: 'ټولګه',
        'Book catalog': 'د کتابونو لړ',
        'Manage titles and available copies.':
            'سرلیکونه او شته نسخې اداره کړئ.',
        'Add a title': 'کتاب ورزیات کړئ',
        Title: 'سرلیک',
        Author: 'لیکوال',
        'ISBN / inventory code': 'ISBN / د موجودۍ کوډ',
        Category: 'کټګوري',
        'Publication year': 'د خپرېدو کال',
        Copies: 'نسخې',
        'Add book': 'کتاب ورزیات کړئ',
        shown: 'ښودل شوي',
        Search: 'لټون',
        'Search title, author, ISBN': 'سرلیک، لیکوال یا ISBN ولټوئ',
        Inventory: 'موجودي',
        ISBN: 'ISBN',
        Manage: 'اداره',
        available: 'شته',
        'Edit / remove': 'سمون / لرې کول',
        'Save changes': 'بدلونونه خوندي کړئ',
        'ISBN or inventory code': 'ISBN یا د موجودۍ کوډ',
        'Remove book': 'کتاب لرې کړئ',
        'No books match this search.': 'له دې لټون سره سم کتاب نشته.',
        Community: 'ټولنه',
        'Register members and manage account status.':
            'غړي ثبت او د هغوی حالت اداره کړئ.',
        'Email (optional)': 'ایمیل (اختیاري)',
        'Phone (optional)': 'ټیلیفون (اختیاري)',
        'Member directory': 'د غړو لړ',
        'Search name, number, email': 'نوم، شمېره یا ایمیل ولټوئ',
        Contact: 'اړیکه',
        Status: 'حالت',
        Action: 'کړنه',
        active: 'فعال',
        suspended: 'ځنډول شوی',
        Suspend: 'ځنډول',
        Reactivate: 'بیا فعالول',
        'No members match this search.': 'له دې لټون سره سم غړی نشته.',
        Loans: 'پورونه',
        'Issue books, track due dates, and record returns.':
            'کتابونه پور کړئ، د بېرته سپارلو نېټې وڅارئ او بېرته سپارل ثبت کړئ.',
        'Issue a book': 'د کتاب پور ثبت کړئ',
        'Select an available title': 'یو شته کتاب وټاکئ',
        'Select a member': 'یو غړی وټاکئ',
        'Issue loan': 'پور ثبت کړئ',
        'Loan history': 'د پورونو مخینه',
        Borrowed: 'د پور نېټه',
        Due: 'د بېرته سپارلو نېټه',
        Returned: 'بېرته سپارل شوی',
        Overdue: 'ناوخته',
        'On loan': 'پور شوی',
        'Record return': 'بېرته سپارل ثبت کړئ',
        'No loans recorded.': 'پور نه دی ثبت شوی.',
        'Queue titles for members and fulfill them in order.':
            'د غړو لپاره کتابونه ریزرف او غوښتنې په نوبت ترسره کړئ.',
        'Add to the queue': 'ریزرف کتار ته ورزیات کړئ',
        'Select a title': 'یو کتاب وټاکئ',
        'Reserve title': 'کتاب ریزرف کړئ',
        'Reservation queue': 'د ریزرف کتار',
        Reserved: 'د ریزرف نېټه',
        queued: 'په کتار کې',
        fulfilled: 'ترسره شوی',
        cancelled: 'لغوه شوی',
        'Fulfill & issue': 'ترسره او پور کړئ',
        Cancel: 'لغوه کول',
        'No reservations recorded.': 'ریزرف نه دی ثبت شوی.',
        Platform: 'برخې',
        'Library home': 'د کتابتون کورپاڼه',
        Settings: 'امستنې',
        'Profile settings': 'د حساب امستنې',
        'Log out': 'وتل',
        Profile: 'حساب',
        Security: 'امنیت',
        Appearance: 'بڼه',
        'Library settings': 'د کتابتون امستنې',
        'Manage your profile and account settings':
            'خپل حساب او شخصي معلومات اداره کړئ',
        'Library profile': 'د کتابتون معلومات',
        'Manage your library details and lending rules.':
            'د کتابتون معلومات او د پور اصول اداره کړئ.',
        'Library name': 'د کتابتون نوم',
        'Welcome message': 'د ښه راغلاست پیغام',
        'Contact email': 'د اړیکې ایمیل',
        Phone: 'ټیلیفون',
        Address: 'پته',
        'Library logo': 'د کتابتون نښه',
        'Upload a logo': 'نښه پورته کړئ',
        'Remove current logo': 'اوسنۍ نښه لرې کړئ',
        'Recommended: square image, up to 2 MB.':
            'مربع انځور تر ۲ مېګابایټه پورې غوره دی.',
        'Lending rules': 'د پور اصول',
        'Loan period (days)': 'د پور موده (ورځې)',
        'Maximum active loans per member': 'د هر غړي د فعالو پورونو اعظمي شمېر',
        'These rules apply to new loans and reservation fulfillment.':
            'دا اصول پر نویو پورونو او د ریزرفونو پر ترسره کولو پلي کېږي.',
        'Save settings': 'امستنې خوندي کړئ',
        'Settings saved.': 'امستنې خوندي شوې.',
        'Use 1 to 60 days.': 'له ۱ تر ۶۰ ورځو پورې وټاکئ.',
        'Use 1 to 50 books per member.':
            'د هر غړي لپاره له ۱ تر ۵۰ کتابونو پورې وټاکئ.',
        'Log in': 'ننوتل',
        'Log in to your account': 'خپل حساب ته ننوځئ',
        'Enter your email and password below to log in':
            'د ننوتلو لپاره خپل ایمیل او پټنوم ولیکئ',
        'Email address': 'د ایمیل پته',
        Email: 'ایمیل',
        Password: 'پټنوم',
        'Forgot your password?': 'پټنوم مو هېر شوی؟',
        Dashboard: 'ډشبورډ',
        'Register member': 'غړی ثبت کړئ',
        'Edit member': 'د غړي معلومات سم کړئ',
        'Total copies': 'د ټولو نسخو شمېر',
        'Remove "{title}" from the catalog?':
            'ایا «{title}» د کتابونو له لړ څخه لرې کړئ؟',
        Loading: 'پورته کېږي',
        Breadcrumb: 'لارښود لاره',
        More: 'نور',
        'Displays the mobile sidebar.': 'د موبایل اړخ‌پټه ښکاره کوي.',
        'Remember me': 'ما په یاد وساته',
        'Forgot password': 'پټنوم هېر شوی',
        'Enter your email to receive a password reset link':
            'د پټنوم د بدلولو لینک لپاره خپل ایمیل ولیکئ',
        'Email password reset link': 'د پټنوم د بدلولو لینک واستوئ',
        'Or, return to': 'یا بېرته',
        'log in': 'ننوتل',
        'Reset password': 'پټنوم بدل کړئ',
        'Please enter your new password below': 'خپل نوی پټنوم ولیکئ',
        'Confirm password': 'پټنوم تایید کړئ',
        'Confirm your password': 'خپل پټنوم تایید کړئ',
        'This is a secure area of the application. Please confirm your password before continuing.':
            'دا د اپلېکېشن خوندي برخه ده. له دوام مخکې خپل پټنوم تایید کړئ.',
        'Confirm with passkey': 'د پاس‌کي له لارې تایید',
        'Confirming...': 'تایید کېږي...',
        'Or confirm with password': 'یا په پټنوم تایید کړئ',
        'Email verification': 'د ایمیل تایید',
        'Please verify your email address by clicking on the link we just emailed to you.':
            'د خپل ایمیل د تایید لپاره پر لېږل شوي لینک کلیک وکړئ.',
        'A new verification link has been sent to the email address you provided during registration.':
            'ستاسو د ثبت شوي ایمیل پتې ته د تایید نوی لینک ولېږل شو.',
        'Resend verification email': 'د تایید ایمیل بیا ولېږئ',
        'Two-factor authentication': 'دوه پړاوه تایید',
        'Recovery code': 'د بېرته ترلاسه کولو کوډ',
        'Please confirm access to your account by entering one of your emergency recovery codes.':
            'د خپل حساب د لاسرسي د تایید لپاره د بېرته ترلاسه کولو یو کوډ ولیکئ.',
        'login using an authentication code': 'د تایید کوډ په کارولو ننوتل',
        'Authentication code': 'د تایید کوډ',
        'Enter the authentication code provided by your authenticator application.':
            'د تاییدوونکي اپلېکېشن کوډ ولیکئ.',
        'login using a recovery code': 'د بېرته ترلاسه کولو کوډ په کارولو ننوتل',
        'Enter recovery code': 'د بېرته ترلاسه کولو کوډ ولیکئ',
        Continue: 'دوام',
        'or you can': 'یا تاسو کولای شئ',
        'Update your name and email address': 'خپل نوم او ایمیل پته بدل کړئ',
        Name: 'نوم',
        'Full name': 'بشپړ نوم',
        'Your email address is unverified.': 'ستاسو ایمیل پته تایید شوې نه ده.',
        'Click here to re-send the verification email.':
            'د تایید ایمیل د بیا لېږلو لپاره دلته کلیک وکړئ.',
        'A new verification link has been sent to your email address.':
            'ستاسو ایمیل ته د تایید نوی لینک ولېږل شو.',
        Save: 'خوندي کول',
        'Update password': 'پټنوم بدل کړئ',
        'Ensure your account is using a long, random password to stay secure':
            'د خونديتوب لپاره اوږد او تصادفي پټنوم وکاروئ',
        'Current password': 'اوسنی پټنوم',
        'New password': 'نوی پټنوم',
        'Appearance settings': 'د بڼې امستنې',
        'Update the appearance settings for your account':
            'د خپل حساب د بڼې امستنې بدل کړئ',
        Light: 'روښانه',
        Dark: 'تیاره',
        System: 'سیسټم',
        'Delete account': 'حساب ړنګ کړئ',
        'Delete your account and all of its resources':
            'خپل حساب او ټول معلومات یې ړنګ کړئ',
        Warning: 'خبرداری',
        'Please proceed with caution, this cannot be undone.':
            'په احتیاط سره دوام ورکړئ؛ دا کار بېرته نه شي راګرځېدای.',
        'Are you sure you want to delete your account?':
            'ایا ډاډه یاست چې خپل حساب ړنګول غواړئ؟',
        'Once your account is deleted, all of its resources and data will also be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.':
            'د حساب له ړنګېدو سره به ټول معلومات یې هم د تل لپاره ړنګ شي. د تایید لپاره خپل پټنوم ولیکئ.',
        'No passkeys yet': 'تر اوسه پاس‌کي نشته',
        'Add a passkey to sign in without a password':
            'له پټنوم پرته د ننوتلو لپاره پاس‌کي ورزیات کړئ',
        Passkeys: 'پاس‌کي',
        'Manage your passkeys for passwordless sign-in':
            'له پټنوم پرته د ننوتلو پاس‌کي اداره کړئ',
        'Manage your two-factor authentication settings':
            'دوه پړاوه تایید اداره کړئ',
        'You will be prompted for a secure, random pin during login, which you can retrieve from the TOTP-supported application on your phone.':
            'د ننوتلو پر مهال به له تاسو خوندي کوډ وغوښتل شي؛ دا کوډ د خپل موبایل په TOTP اپلېکېشن کې موندلای شئ.',
        'Disable 2FA': 'دوه پړاوه تایید بند کړئ',
        'When you enable two-factor authentication, you will be prompted for a secure pin during login. This pin can be retrieved from a TOTP-supported application on your phone.':
            'دوه پړاوه تایید فعال کړئ، نو د ننوتلو پر مهال به د موبایل د TOTP اپلېکېشن خوندي کوډ وغوښتل شي.',
        'Continue setup': 'امستنې ته دوام ورکړئ',
        'Enable 2FA': 'دوه پړاوه تایید فعال کړئ',
        Previous: 'مخکینی',
        Next: 'بل',
        'Book added to the catalog.': 'کتابونو لړ ته کتاب ورزیات شو.',
        'Book details updated.': 'د کتاب معلومات تازه شول.',
        'Book removed from the catalog.': 'کتاب له لړ څخه لرې شو.',
        'Member registered.': 'غړی ثبت شو.',
        'Member details updated.': 'د غړي معلومات تازه شول.',
        'Loan issued.': 'پور ثبت شو.',
        'Book returned.': 'د کتاب بېرته سپارل ثبت شول.',
        'Reservation added to the queue.': 'ریزرف کتار ته ورزیات شو.',
        'Reservation fulfilled and loan issued.': 'ریزرف ترسره او پور ثبت شو.',
        'Reservation cancelled.': 'ریزرف لغوه شو.',
        'Profile updated.': 'حساب تازه شو.',
        'Password updated.': 'پټنوم تازه شو.',
        'Total copies cannot be lower than the number currently on loan.':
            'د ټولو نسخو شمېر د اوسنیو پور شوو کتابونو له شمېر څخه کمېدای نه شي.',
        'Books with loan or reservation history cannot be deleted.':
            'هغه کتابونه چې د پور یا ریزرف مخینه لري نه شي ړنګېدای.',
        'Suspended members cannot borrow books.':
            'ځنډول شوي غړي کتاب نه شي پور کولای.',
        'Suspended members cannot make reservations.':
            'ځنډول شوي غړي کتاب نه شي ریزرف کولای.',
        'No copies of this title are currently available.':
            'دا کتاب اوس شتون نه لري.',
        'This title has queued reservations. Fulfill them from the reservations page first.':
            'د دې کتاب لپاره ریزرفونه په کتار کې دي. لومړی یې د ریزرفونو له پاڼې ترسره کړئ.',
        'This loan has already been returned.':
            'دا کتاب مخکې بېرته سپارل شوی دی.',
        'This member already has an active reservation for the title.':
            'دې غړي د دې کتاب لپاره فعال ریزرف لري.',
        'Only queued reservations can be fulfilled.':
            'یوازې په کتار کې ریزرفونه ترسره کېدای شي.',
        'Reservations must be fulfilled in queue order.':
            'ریزرفونه باید د کتار په ترتیب ترسره شي.',
        'No copies are currently available.': 'اوس هېڅ نسخه شتون نه لري.',
        'This reservation can no longer be cancelled.':
            'دا ریزرف نور نه شي لغوه کېدای.',
        'This member has reached the active loan limit.':
            'دا غړی د فعالو پورونو اعظمي حد ته رسېدلی دی.',
        'Library settings saved.': 'د کتابتون امستنې خوندي شوې.',
    },
};

const localeFormats: Record<Locale, string> = {
    en: 'en-US',
    fa: 'fa-IR',
    ps: 'ps-AF',
};

const supplementalTranslations: Record<
    Exclude<Locale, 'en'>,
    TranslationCatalog
> = {
    fa: {
        'email@example.com': 'email@example.com',
        Welcome: 'خوش‌آمدید',
        'Library statistics': 'آمار کتابخانه',
        'English welcome message': 'پیام خوش‌آمدگویی انگلیسی',
        'Persian welcome message': 'پیام خوش‌آمدگویی فارسی',
        'Pashto welcome message': 'پیام خوش‌آمدگویی پشتو',
        Sidebar: 'نوار کناری',
        'Toggle sidebar': 'باز و بسته‌کردن نوار کناری',
        'Forgot your password?': 'گذرواژه را فراموش کرده‌اید؟',
        of: 'از',
        available: 'موجود',
        'Show password': 'نمایش گذرواژه',
        'Hide password': 'پنهان‌کردن گذرواژه',
        Pagination: 'صفحه‌بندی',
        Added: 'افزوده‌شده',
        'Last used': 'آخرین استفاده',
        Remove: 'حذف',
        'Remove passkey': 'حذف کلید عبور',
        'Are you sure you want to remove the "{name}" passkey? You will no longer be able to use it to sign in.':
            'آیا مطمئن هستید که می‌خواهید کلید عبور «{name}» را حذف کنید؟ پس از آن نمی‌توانید با آن وارد شوید.',
        'Removing...': 'در حال حذف...',
        'Passkeys are not supported in this browser.':
            'این مرورگر از کلید عبور پشتیبانی نمی‌کند.',
        'Add passkey': 'افزودن کلید عبور',
        'Passkey name': 'نام کلید عبور',
        'e.g., MacBook Pro, iPhone': 'برای نمونه: MacBook Pro یا iPhone',
        'A name helps you identify this passkey later.':
            'نامی انتخاب کنید تا بعداً این کلید عبور را بشناسید.',
        'Registering...': 'در حال ثبت...',
        'Register passkey': 'ثبت کلید عبور',
        '2FA recovery codes': 'کدهای بازیابی تأیید دومرحله‌ای',
        'Recovery codes let you regain access if you lose your 2FA device. Store them in a secure password manager.':
            'اگر دستگاه تأیید دومرحله‌ای خود را گم کردید، با کدهای بازیابی می‌توانید دوباره وارد شوید. آن‌ها را در جای امن نگه دارید.',
        Hide: 'پنهان‌کردن',
        View: 'نمایش',
        'recovery codes': 'کدهای بازیابی',
        'Regenerate codes': 'ساخت دوبارهٔ کدها',
        'Recovery codes': 'کدهای بازیابی',
        'Loading recovery codes': 'در حال بارگذاری کدهای بازیابی',
        'Each recovery code can be used once to access your account and will be removed after use. If you need more, click':
            'هر کد بازیابی فقط یک بار قابل استفاده است و پس از استفاده حذف می‌شود. برای دریافت کدهای بیشتر کلیک کنید',
        Back: 'بازگشت',
        Confirm: 'تأیید',
        'or, enter the code manually': 'یا کد را به‌صورت دستی وارد کنید',
        'Two-factor authentication enabled': 'تأیید دومرحله‌ای فعال شد',
        'Two-factor authentication is now enabled. Scan the QR code or enter the setup key in your authenticator app.':
            'تأیید دومرحله‌ای فعال شد. کد QR را اسکن کنید یا کلید راه‌اندازی را در برنامهٔ تأیید هویت وارد کنید.',
        Close: 'بستن',
        'Verify authentication code': 'تأیید کد احراز هویت',
        'Enter the 6-digit code from your authenticator app':
            'کد ۶ رقمی برنامهٔ تأیید هویت خود را وارد کنید',
        'Enable two-factor authentication': 'فعال‌کردن تأیید دومرحله‌ای',
        'To finish enabling two-factor authentication, scan the QR code or enter the setup key in your authenticator app':
            'برای تکمیل فعال‌سازی، کد QR را اسکن کنید یا کلید راه‌اندازی را در برنامهٔ تأیید هویت وارد کنید',
        'Sign in with a passkey': 'ورود با کلید عبور',
        'Authenticating...': 'در حال احراز هویت...',
        'Or continue with email': 'یا با ایمیل ادامه دهید',
        'Something went wrong.': 'مشکلی پیش آمد.',
        'Your email address is unverified': 'نشانی ایمیل شما تأیید نشده است',
    },
    ps: {
        'email@example.com': 'email@example.com',
        Welcome: 'ښه راغلاست',
        'Library statistics': 'د کتابتون شمېرې',
        'English welcome message': 'د انګلیسي ښه راغلاست پیغام',
        'Persian welcome message': 'د فارسي ښه راغلاست پیغام',
        'Pashto welcome message': 'د پښتو ښه راغلاست پیغام',
        Sidebar: 'اړخ‌پټه',
        'Toggle sidebar': 'اړخ‌پټه پرانیستل یا تړل',
        'Forgot your password?': 'پټنوم مو هېر شوی؟',
        of: 'له',
        available: 'شته',
        'Show password': 'پټنوم ښکاره کړئ',
        'Hide password': 'پټنوم پټ کړئ',
        Pagination: 'پاڼه‌بندي',
        Added: 'زیات شوی',
        'Last used': 'وروستی کارول',
        Remove: 'لرې کول',
        'Remove passkey': 'پاس‌کي لرې کړئ',
        'Are you sure you want to remove the "{name}" passkey? You will no longer be able to use it to sign in.':
            'ایا ډاډه یاست چې «{name}» پاس‌کي لرې کړئ؟ بیا به د ننوتلو لپاره کار ترې وانخلئ.',
        'Removing...': 'لرې کېږي...',
        'Passkeys are not supported in this browser.':
            'دا براوزر د پاس‌کي ملاتړ نه کوي.',
        'Add passkey': 'پاس‌کي ورزیات کړئ',
        'Passkey name': 'د پاس‌کي نوم',
        'e.g., MacBook Pro, iPhone': 'لکه: MacBook Pro یا iPhone',
        'A name helps you identify this passkey later.':
            'نوم مرسته کوي چې وروسته دا پاس‌کي وپېژنئ.',
        'Registering...': 'ثبتېږي...',
        'Register passkey': 'پاس‌کي ثبت کړئ',
        '2FA recovery codes': 'دوه پړاوه تایید د بېرته ترلاسه کولو کوډونه',
        'Recovery codes let you regain access if you lose your 2FA device. Store them in a secure password manager.':
            'که د دوه پړاوه تایید وسیله مو ورکه شي، د بېرته ترلاسه کولو کوډونو له لارې حساب ته ننوتلای شئ. په خوندي ځای کې یې وساتئ.',
        Hide: 'پټول',
        View: 'ښودل',
        'recovery codes': 'د بېرته ترلاسه کولو کوډونه',
        'Regenerate codes': 'کوډونه بیا جوړ کړئ',
        'Recovery codes': 'د بېرته ترلاسه کولو کوډونه',
        'Loading recovery codes': 'د بېرته ترلاسه کولو کوډونه پورته کېږي',
        'Each recovery code can be used once to access your account and will be removed after use. If you need more, click':
            'هر کوډ یوازې یو ځل کارول کېږي او له کارولو وروسته لرې کېږي. د نورو کوډونو لپاره کلیک وکړئ',
        Back: 'شاته',
        Confirm: 'تایید',
        'or, enter the code manually': 'یا کوډ په لاس دننه کړئ',
        'Two-factor authentication enabled': 'دوه پړاوه تایید فعال شو',
        'Two-factor authentication is now enabled. Scan the QR code or enter the setup key in your authenticator app.':
            'دوه پړاوه تایید فعال شو. QR کوډ سکین کړئ یا د تایید اپلېکېشن کې د تنظیم کیلي دننه کړئ.',
        Close: 'بندول',
        'Verify authentication code': 'د تایید کوډ تایید کړئ',
        'Enter the 6-digit code from your authenticator app':
            'د تایید اپلېکېشن ۶ عددي کوډ ولیکئ',
        'Enable two-factor authentication': 'دوه پړاوه تایید فعال کړئ',
        'To finish enabling two-factor authentication, scan the QR code or enter the setup key in your authenticator app':
            'د فعالولو د بشپړولو لپاره QR کوډ سکین کړئ یا د تایید اپلېکېشن کې د تنظیم کیلي دننه کړئ',
        'Sign in with a passkey': 'د پاس‌کي له لارې ننوځئ',
        'Authenticating...': 'تایید کېږي...',
        'Or continue with email': 'یا د ایمیل له لارې دوام ورکړئ',
        'Something went wrong.': 'یوه ستونزه پېښه شوه.',
        'Your email address is unverified': 'ستاسو ایمیل پته تایید شوې نه ده',
    },
};

let serverLocale: Locale = 'en';

export function setServerLocale(locale: Locale): void {
    serverLocale = locale;
}

export function getLocale(): Locale {
    if (typeof document === 'undefined') {
        return serverLocale;
    }

    const locale = document.documentElement.lang.split('-')[0];

    return locale === 'fa' || locale === 'ps' ? locale : 'en';
}

export function t(
    key: string,
    values: Record<string, string | number> = {},
): string {
    const locale = getLocale();
    let translated =
        locale === 'en'
            ? key
            : (translations[locale][key] ??
              supplementalTranslations[locale][key] ??
              key);

    for (const [name, value] of Object.entries(values)) {
        translated = translated.replace(`{${name}}`, String(value));
    }

    return translated;
}

export function formatNumber(value: number): string {
    return new Intl.NumberFormat(localeFormats[getLocale()]).format(value);
}

export function formatDate(value: string | Date): string {
    return new Intl.DateTimeFormat(localeFormats[getLocale()]).format(
        new Date(value),
    );
}
