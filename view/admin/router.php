<?php
$activeTab = $activeTab ?? 'overview';

switch ($activeTab) {
  case 'tours':
    require __DIR__ . '/home/tours.php';
    break;
  case 'users':
    require __DIR__ . '/home/users.php';
    break;
  case 'reviews':
    require __DIR__ . '/home/reviews.php';
    break;
  case 'bookings':
    require __DIR__ . '/home/bookings.php';
    break;
  case 'notifications':
    require __DIR__ . '/home/notifications.php';
    break;
  case 'contact':
    require __DIR__ . '/home/contact.php';
    break;
  case 'overview':
  default:
    require __DIR__ . '/home/index.php';
    break;
}