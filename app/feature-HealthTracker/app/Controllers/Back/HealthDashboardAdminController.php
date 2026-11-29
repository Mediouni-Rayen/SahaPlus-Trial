<?php
declare(strict_types=1);
final class HealthDashboardAdminController extends Controller { public function index():void { $this->title='Health Tracker Administration'; $this->page='admin-health'; $this->render('back/dashboard'); } }
