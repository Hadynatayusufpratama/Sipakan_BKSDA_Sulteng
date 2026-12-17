<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## SIPAKAN BKSDA Sulteng

The application uses session-based authentication. Run `php artisan migrate` to add the `role` field to `users` and the nullable officer assignment to `jadwal_pakan`. There is no public registration or default account: provision accounts through your trusted administrative process, set their role to `admin` or `petugas`, and store passwords using Laravel's hasher. New accounts default to the least-privileged `petugas` role.

Existing jadwal records have no officer assignment after the role and assignment migrations. In Admin > Jadwal, choose a month and optionally narrow the active satwa and approved active Petugas before selecting **Acak Jadwal 1 Bulan**. The generator creates one daily task per selected satwa and balances monthly assignments across the selected officers. Regenerating a month replaces clean, unstarted pending drafts for the selected satwa; completed reports and pending tasks with checkpoint/report evidence are preserved. Petugas can filter their dashboard to review their full monthly schedule.

Uploaded proof photos use Laravel's `public` disk. Run `php artisan storage:link` in deployments that serve images through the local public storage symlink.

Satwa records may include provenance and per-animal weight. Feeding standards are quantities per kg per animal per session; the recommendation is `standard × current weight × number of active animals`, and each completed report stores the weight and calculated recommendation used at that time. Keep weights current in Admin > Satwa.

Legacy banana stock recorded in `sisir` is migrated using the explicit ratio **1 sisir = 10 buah**. The migration converts current stock, minimum thresholds, schedule usage, standard portions, and matching inventory history; historical inventory notes record the conversion. New banana stock entered as `sisir` is normalized to `buah` using the same ratio.

Petugas may submit an absence request for an assigned date/session from the monthly task list. Admin reviews these requests in **Perizinan Pegawai**. An approved request remains linked to its schedule for audit history, is excluded from active workload totals, and blocks checkpoint/report submission. Supporting leave and death documents are stored on Laravel's private local disk and downloaded through authenticated Admin routes. Feeding-report documents and proof images use the `public` disk; run `php artisan storage:link` to serve them locally.

Record animal deaths from Admin > Satwa. The remaining animal count is reduced, and the satwa is deactivated when the count reaches zero; schedules and reports are retained.

The QR checkpoint feature stores the verified scan time in the authenticated Petugas session and in `checkpoint_at` when that migrated column is available; installations without it continue to use the task's standard `updated_at` timestamp. The session gate must be present to submit the report. Admin QR stickers use signatures derived from `APP_KEY`, so regenerate and reprint stickers after rotating the application key. Petugas camera scanning requires browser camera permission, HTTPS (or localhost), and access to the pinned scanner CDN. GPS coordinates are collected with the feeding report, not the QR checkpoint.

WhatsApp reminders are click-to-send links; the application does not send messages automatically. Run `php artisan migrate` to add or repair the nullable `nomor_hp` field, then enter each Petugas number in Admin > Kelola Petugas. Indonesian local numbers beginning with `08` are normalized to `62` when saved. After scheduling, Admin can open the prefilled reminder from the distribution banner or the pending task card.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
