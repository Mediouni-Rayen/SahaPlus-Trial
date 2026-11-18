<?php
class PresentationController {
    function index() {
        global $config;
        view('home', [
            'title'     => $config['app_name'] . ' · Présentation du projet',
            'appUrl'    => $config['app_url'],
            'hero'      => Project::hero(),
            'stats'     => Project::stats(),
            'actors'    => Project::actors(),
            'entities'  => Project::entities(),
            'steps'     => Project::steps(),
            'strengths' => Project::strengths(),
            'techs'     => Project::technologies(),
        ]);
    }
}
