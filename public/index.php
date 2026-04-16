<?php


require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/helpers/auth.php';

require_once __DIR__ . '/../app/controllers/authController.php';
require_once __DIR__ . '/../app/controllers/activityController.php';
require_once __DIR__ . '/../app/controllers/scoringController.php';
require_once __DIR__ . '/../app/controllers/dashboardController.php';
require_once __DIR__ . '/../app/controllers/settingsController.php';
require_once __DIR__ . '/../app/controllers/runHistoryController.php';


$action = isset($_GET['action']) ? $_GET['action'] : '';

$authController = new AuthController($pdo);
$activityController = new ActivityController($pdo);
$scoringController = new ScoringController($pdo);
$dashboardController = new DashboardController($pdo);
$settingsController = new SettingsController($pdo);
$runHistoryController = new RunHistoryController($pdo);

switch ($action) {
    case 'login':
        $authController->login();
        break;

    case 'authenticate':
        $authController->authenticate();
        break;

    case 'logout':
        $authController->logout();
        break;

    case 'logActivity':
        $activityController->logActivity();
        break;   

    case 'generateScores':
        requireAdminLogin();
        $scoringController->generateScores();
        break;

    case 'runScoringNow':
          requireAdminLogin();
        $scoringController->runScoringNow();
    break;

    case 'dashboard':
          requireAdminLogin();
        $dashboardController->index();
        break;

    case 'exportDashboardCsv':
          requireAdminLogin();
        $dashboardController->exportCsv();
        break;

    case 'exportDashboardPdf':
          requireAdminLogin();
        $dashboardController->exportPdf();
        break;

    case 'scoringRules':
          requireAdminLogin();
        $settingsController->scoringRules();
        break;

    case 'editScoringRule':
          requireAdminLogin();
        $settingsController->editScoringRule();
        break;

    case 'updateScoringRule':
          requireAdminLogin();
        $settingsController->updateScoringRule();
        break;

    case 'addScoringRule':
          requireAdminLogin();
        $settingsController->addScoringRule();
        break;

    case 'saveScoringRule':
          requireAdminLogin();
        $settingsController->saveScoringRule();
        break;

    case 'deleteScoringRule':
          requireAdminLogin();
        $settingsController->deleteScoringRule();
        break;

    case 'runHistory':
          requireAdminLogin();
        $runHistoryController->index();
    break;

    default:
        echo "Lead Priority Analyzer is running.";
        break;
}