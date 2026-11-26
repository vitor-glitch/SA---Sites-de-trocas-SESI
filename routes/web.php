<?php
return [
 'GET /login' => ['AuthController','login'], 'POST /login' => ['AuthController','authenticate'],
 'GET /register' => ['AuthController','register'], 'POST /register' => ['AuthController','store'],
 'GET /logout' => ['AuthController','logout'], 'GET /forgot' => ['AuthController','forgot'], 'POST /forgot' => ['AuthController','sendReset'],
 'GET /reset' => ['AuthController','reset'], 'POST /reset' => ['AuthController','updatePassword'],
 'GET /home' => ['HomeController','index'], 'GET /' => ['HomeController','index'],
 'GET /discover' => ['DiscoveryController','index'], 'GET /search' => ['DiscoveryController','search'],
 'GET /swaps' => ['SwapController','index'], 'GET /swap' => ['SwapController','show'],
 'GET /swaps/create' => ['SwapController','create'], 'POST /swaps/create' => ['SwapController','store'],
 'POST /swaps/favorite' => ['FavoriteController','toggle'], 'GET /favorites' => ['FavoriteController','index'],
 'GET /profile' => ['ProfileController','show'], 'GET /profile/edit' => ['ProfileController','edit'], 'POST /profile/update' => ['ProfileController','update'],
 'GET /chat' => ['ChatController','index'], 'POST /chat/send' => ['ChatController','send'], 'POST /chat/start' => ['ChatController','start'],
 'GET /ranking' => ['RankingController','index'],
 'GET /lost-found' => ['LostFoundController','index'], 'GET /support' => ['SupportController','index'], 'POST /support' => ['SupportController','store'], 'POST /rating' => ['RatingController','store'], 'POST /report' => ['ReportController','store'],
 'GET /settings' => ['ProfileController','settings'], 'POST /settings/theme' => ['ProfileController','theme'],
 'GET /terms' => ['PageController','terms'], 'GET /privacy' => ['PageController','privacy'],
 'GET /admin' => ['AdminController','index'], 'GET /director' => ['DirectorController','index'], 'POST /director' => ['DirectorController','store'], 'GET /upload' => ['UploadController','serve'],
];
