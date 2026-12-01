<?php
/**
 * Cyber Security Assistant - AJAX API
 * Actions: chat, history, clear
 * Supports logged-in users (DB history) and landing-page guests (session history).
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/chatbot/ChatbotService.php';

header('Content-Type: application/json; charset=utf-8');

// POST only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

// CSRF validation (session available for guests on landing page)
$token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Invalid security token']);
    exit;
}

$isLoggedIn = Auth::isLoggedIn();
$user = null;

if ($isLoggedIn) {
    Auth::requireRole('admin', 'analyst', 'user');
    $user = Auth::currentUser();
}

$action = $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'chat':
            handleChat($user);
            break;
        case 'history':
            handleHistory($user);
            break;
        case 'clear':
            handleClear($user);
            break;
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error. Please try again.']);
}

function handleChat(?array $user): void
{
    if (!ChatbotService::checkRateLimit()) {
        http_response_code(429);
        echo json_encode(['success' => false, 'error' => 'Too many requests. Please wait a moment.']);
        return;
    }

    $message = ChatbotService::sanitizeMessage($_POST['message'] ?? '');
    if ($message === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Message cannot be empty']);
        return;
    }

    if (!ChatbotService::isCybersecurityQuestion($message)) {
        $response = ChatbotService::REJECTION_MESSAGE;
    } else {
        $response = ChatbotService::generateResponse($message);
    }

    $plainResponse = strip_tags($response);

    if ($user !== null) {
        ChatbotService::saveHistory(
            (int) $user['id'],
            $user['role'],
            $message,
            $plainResponse
        );
    } else {
        ChatbotService::saveGuestHistory($message, $plainResponse);
    }

    echo json_encode([
        'success'  => true,
        'message'  => $message,
        'response' => $response,
        'allowed'  => $response !== ChatbotService::REJECTION_MESSAGE,
        'time'     => date('H:i'),
    ]);
}

function handleHistory(?array $user): void
{
    $history = [];

    if ($user !== null) {
        $rows = ChatbotService::getHistory((int) $user['id'], 30);
        foreach ($rows as $row) {
            $history[] = [
                'id'       => (int) $row['id'],
                'message'  => $row['message'],
                'response' => $row['response'],
                'time'     => date('H:i', strtotime($row['created_at'])),
            ];
        }
    } else {
        foreach (ChatbotService::getGuestHistory() as $row) {
            $history[] = [
                'message'  => $row['message'],
                'response' => $row['response'],
                'time'     => $row['time'],
            ];
        }
    }

    echo json_encode(['success' => true, 'history' => $history]);
}

function handleClear(?array $user): void
{
    if ($user !== null) {
        ChatbotService::clearHistory((int) $user['id']);
    } else {
        ChatbotService::clearGuestHistory();
    }
    echo json_encode(['success' => true, 'message' => 'Chat history cleared']);
}
