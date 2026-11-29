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
    }
    $controller->{$action}();
?>