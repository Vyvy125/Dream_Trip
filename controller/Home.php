<?php
require_once "config/db.php";
require_once "model/TourModel.php";
require_once "model/DestinationModel.php";
require_once "model/TestimonialModel.php";
require_once "model/FavoriteModel.php";

class Home {
  public function index() {
    if (session_status() === PHP_SESSION_NONE) {
      session_start();
    }

    $tourModel = new TourModel();
    $featuredTours = $tourModel->getFeaturedTours(4);

    $destinationModel = new DestinationModel();
    $featuredDestinations = $destinationModel->getFeaturedDestinations(20);

    $testimonialModel = new TestimonialModel();
    $testimonials = $testimonialModel->getFeaturedTestimonials(10);

    $favoriteModel = new FavoriteModel();
    $userId = (int) ($_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? 0);
    $userFavoriteIds = $favoriteModel->getFavoriteTourIdsByUser($userId);

    require_once "view/home/index.php";
  }
}
?>