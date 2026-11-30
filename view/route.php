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
    }
    $controller->{$action}();
?>