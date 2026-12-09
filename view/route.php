<?php
    require_once "controller/{$controller}.php";
    switch($controller) {
        case "Home":
            $controller = new Home();
            break;
        case "Auth":
            $controller = new Auth();
            break;
        case "Explore":
            $controller = new Explore();
            break;
        case "Schedule":
            $controller = new Schedule();
            break;
       case "Tour":
            $controller = new Tour();
            if (strtolower($action ?? '') === 'togglefavorite' && method_exists($controller, 'toggleFavorite')) {
                $controller->toggleFavorite();
                exit;
            }
            $controller->{$action}();
            break;
        case "News":
            $controller = new News();
            break;
        case "Review":
            $controller = new Review();
            break;
        case "Contact":
            $controller = new Contact();
            break;
        case "User":
            $controller = new User();
            break;
        case "Booking":
            $controller = new Booking();
            break;
        case "Policy":
            $controller = new Policy();
            break;
        case "Admin":
            $controller = new Admin();
            $controller->{$action}();
            break;
    }
    $controller->{$action}();
?>