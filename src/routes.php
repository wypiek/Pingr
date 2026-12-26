<?php
declare(strict_types=1);

/*
 * Every page of the site: [method, path, who may use it, handler].
 *
 *   public  anyone
 *   user    logged-in members
 *   sudo    logged-in members who typed their password in the last 30 minutes
 *   admin   admins who typed their password in the last 30 minutes
 *
 * Every POST also needs a valid form token (see App::run), so nothing here has to check for one.
 */

namespace Pingr\Controllers;

return [
    ['GET',  '/',                          'public', [HomeController::class, 'index']],
    ['GET',  '/about',                     'public', [HomeController::class, 'about']],
    ['GET',  '/browse',                    'user',   [HomeController::class, 'browse']],

    ['GET',  '/signup',                    'public', [AccountController::class, 'signupForm']],
    ['POST', '/signup',                    'public', [AccountController::class, 'signup']],
    ['GET',  '/login',                     'public', [AccountController::class, 'loginForm']],
    ['POST', '/login',                     'public', [AccountController::class, 'login']],
    ['GET',  '/login/code',                'public', [AccountController::class, 'codeForm']],
    ['POST', '/login/code',                'public', [AccountController::class, 'code']],
    ['GET',  '/recover',                   'public', [AccountController::class, 'recoverForm']],
    ['POST', '/recover',                   'public', [AccountController::class, 'recover']],
    ['POST', '/logout',                    'user',   [AccountController::class, 'logout']],
    ['GET',  '/confirm',                   'user',   [AccountController::class, 'confirmForm']],
    ['POST', '/confirm',                   'user',   [AccountController::class, 'confirm']],

    ['GET',  '/settings',                  'user',   [SettingsController::class, 'profileForm']],
    ['POST', '/settings',                  'user',   [SettingsController::class, 'saveProfile']],
    ['GET',  '/settings/theme',            'user',   [SettingsController::class, 'themeForm']],
    ['POST', '/settings/theme',            'user',   [SettingsController::class, 'saveTheme']],
    ['GET',  '/settings/privacy',          'user',   [SettingsController::class, 'privacyForm']],
    ['POST', '/settings/privacy',          'user',   [SettingsController::class, 'savePrivacy']],
    ['GET',  '/settings/security',         'sudo',   [SettingsController::class, 'security']],
    ['POST', '/settings/password',         'sudo',   [SettingsController::class, 'changePassword']],
    ['POST', '/settings/recovery-code',    'sudo',   [SettingsController::class, 'newRecoveryCode']],
    ['GET',  '/settings/2fa',              'sudo',   [SettingsController::class, 'twoFactorForm']],
    ['POST', '/settings/2fa',              'sudo',   [SettingsController::class, 'enableTwoFactor']],
    ['POST', '/settings/2fa/off',          'sudo',   [SettingsController::class, 'disableTwoFactor']],
    ['POST', '/settings/sessions/{id}/end', 'sudo',  [SettingsController::class, 'endSession']],
    ['POST', '/settings/sessions/end-others', 'sudo', [SettingsController::class, 'endOtherSessions']],
    ['POST', '/settings/export',           'sudo',   [SettingsController::class, 'export']],
    ['POST', '/settings/delete',           'sudo',   [SettingsController::class, 'deleteAccount']],
    ['GET',  '/invites',                   'user',   [SettingsController::class, 'invites']],
    ['POST', '/invites',                   'user',   [SettingsController::class, 'createInvite']],
    ['POST', '/invites/{id}/delete',       'user',   [SettingsController::class, 'deleteInvite']],

    ['GET',  '/u/{name}',                  'public', [ProfileController::class, 'show']],
    ['GET',  '/u/{name}/theme.css',        'public', [ProfileController::class, 'theme']],
    ['GET',  '/u/{name}/friends',          'user',   [ProfileController::class, 'friends']],
    ['GET',  '/u/{name}/comments',         'user',   [ProfileController::class, 'comments']],
    ['POST', '/u/{name}/comments',         'user',   [ProfileController::class, 'addComment']],
    ['POST', '/comments/{id}/delete',      'user',   [ProfileController::class, 'deleteComment']],

    ['GET',  '/friends',                   'user',   [FriendController::class, 'index']],
    ['POST', '/friends/top',               'user',   [FriendController::class, 'saveTop']],
    ['POST', '/u/{name}/friend',           'user',   [FriendController::class, 'add']],
    ['POST', '/u/{name}/friend/deny',      'user',   [FriendController::class, 'deny']],
    ['POST', '/u/{name}/unfriend',         'user',   [FriendController::class, 'remove']],
    ['POST', '/u/{name}/ping',             'user',   [FriendController::class, 'ping']],
    ['POST', '/u/{name}/ping/clear',       'user',   [FriendController::class, 'clearPing']],
    ['POST', '/u/{name}/block',            'user',   [FriendController::class, 'block']],
    ['POST', '/u/{name}/unblock',          'user',   [FriendController::class, 'unblock']],

    ['GET',  '/mail',                      'user',   [MailController::class, 'inbox']],
    ['GET',  '/mail/sent',                 'user',   [MailController::class, 'sent']],
    ['GET',  '/mail/new',                  'user',   [MailController::class, 'form']],
    ['POST', '/mail/new',                  'user',   [MailController::class, 'send']],
    ['GET',  '/mail/{id}',                 'user',   [MailController::class, 'read']],
    ['POST', '/mail/{id}/delete',          'user',   [MailController::class, 'delete']],

    ['GET',  '/bulletins',                 'user',   [BulletinController::class, 'index']],
    ['GET',  '/bulletins/new',             'user',   [BulletinController::class, 'form']],
    ['POST', '/bulletins/new',             'user',   [BulletinController::class, 'create']],
    ['GET',  '/bulletins/{id}',            'user',   [BulletinController::class, 'show']],
    ['POST', '/bulletins/{id}/delete',     'user',   [BulletinController::class, 'delete']],

    ['GET',  '/u/{name}/blog',             'public', [BlogController::class, 'index']],
    ['GET',  '/blog/new',                  'user',   [BlogController::class, 'form']],
    ['POST', '/blog/new',                  'user',   [BlogController::class, 'create']],
    ['GET',  '/blog/{id}',                 'public', [BlogController::class, 'show']],
    ['GET',  '/blog/{id}/edit',            'user',   [BlogController::class, 'editForm']],
    ['POST', '/blog/{id}/edit',            'user',   [BlogController::class, 'edit']],
    ['POST', '/blog/{id}/delete',          'user',   [BlogController::class, 'delete']],
    ['POST', '/blog/{id}/kudos',           'user',   [BlogController::class, 'kudos']],
    ['POST', '/blog/{id}/comments',        'user',   [BlogController::class, 'addComment']],
    ['POST', '/blog-comments/{id}/delete', 'user',   [BlogController::class, 'deleteComment']],

    ['GET',  '/u/{name}/photos',           'public', [PhotoController::class, 'index']],
    ['POST', '/photos',                    'user',   [PhotoController::class, 'upload']],
    ['GET',  '/photo/{id}',                'public', [PhotoController::class, 'show']],
    ['GET',  '/photo/{id}/full',           'public', [PhotoController::class, 'full']],
    ['GET',  '/photo/{id}/thumb',          'public', [PhotoController::class, 'thumb']],
    ['POST', '/photo/{id}/avatar',         'user',   [PhotoController::class, 'makeAvatar']],
    ['POST', '/photo/{id}/delete',         'user',   [PhotoController::class, 'delete']],

    ['GET',  '/report/{kind}/{id}',        'user',   [ReportController::class, 'form']],
    ['POST', '/report/{kind}/{id}',        'user',   [ReportController::class, 'send']],

    ['GET',  '/admin',                     'admin',  [AdminController::class, 'index']],
    ['POST', '/admin/settings',            'admin',  [AdminController::class, 'saveSettings']],
    ['POST', '/admin/reports/{id}/resolve', 'admin', [AdminController::class, 'resolveReport']],
    ['GET',  '/admin/users',               'admin',  [AdminController::class, 'users']],
    ['POST', '/admin/users/{id}/ban',      'admin',  [AdminController::class, 'ban']],
    ['POST', '/admin/users/{id}/unban',    'admin',  [AdminController::class, 'unban']],
    ['POST', '/admin/users/{id}/recovery', 'admin',  [AdminController::class, 'issueRecoveryCode']],
    ['POST', '/admin/users/{id}/delete',   'admin',  [AdminController::class, 'deleteUser']],
    ['GET',  '/admin/log',                 'admin',  [AdminController::class, 'log']],
];
