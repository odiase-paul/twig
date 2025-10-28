<?php

require __DIR__ . '/vendor/autoload.php';
session_start();

$loader = new \Twig\Loader\FilesystemLoader(__DIR__ . '/templates');
$twig = new \Twig\Environment($loader);

function load_json($p) {
    if (!file_exists($p)) file_put_contents($p, '[]');
    return json_decode(file_get_contents($p), true);
}

function save_json($p, $d) {
    file_put_contents($p, json_encode($d, JSON_PRETTY_PRINT));
}

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);


/*--------------------------------
| Landing Page
--------------------------------*/
if ($path === '/' || $path === '/landing') {
    echo $twig->render('landing.twig');
    exit;
}


/*--------------------------------
| Signup
--------------------------------*/
if ($path === '/auth/signup') {

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $u = trim($_POST['username'] ?? '');
        $p = trim($_POST['password'] ?? '');

        if (!$u || !$p) {
            echo $twig->render('signup.twig', ['error' => 'Fields required']);
            exit;
        }

        $users = load_json(__DIR__ . '/data/users.json');
        foreach ($users as $x)
            if ($x['username'] === $u) {
                echo $twig->render('signup.twig', ['error' => 'User exists']);
                exit;
            }

        $users[] = ['username' => $u, 'password' => $p];
        save_json(__DIR__ . '/data/users.json', $users);

        header('Location:/auth/login?created=1');
        exit;
    }

    echo $twig->render('signup.twig');
    exit;
}


/*--------------------------------
| Login
--------------------------------*/
if ($path === '/auth/login') {

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $u = trim($_POST['username'] ?? '');
        $p = trim($_POST['password'] ?? '');

        $users = load_json(__DIR__ . '/data/users.json');
        $found = null;

        foreach ($users as $x)
            if ($x['username'] === $u && $x['password'] === $p)
                $found = $x;

        if (!$found) {
            echo $twig->render('login.twig', ['error' => 'Invalid credentials']);
            exit;
        }

        $_SESSION['ticketapp_session'] = $u;
        header('Location:/dashboard');
        exit;
    }

    $created = isset($_GET['created']);
    echo $twig->render('login.twig', ['created' => $created]);
    exit;
}


/*--------------------------------
| Dashboard
--------------------------------*/
if ($path === '/dashboard') {

    if (empty($_SESSION['ticketapp_session'])) {
        header('Location:/auth/login');
        exit;
    }

    $user = $_SESSION['ticketapp_session'];
    $tickets = array_filter(load_json(__DIR__ . '/data/tickets.json'), fn($t) => $t['user'] === $user);

    echo $twig->render('dashboard.twig', ['tickets' => $tickets, 'user' => $user]);
    exit;
}


/*--------------------------------
| TICKETS ROUTE (FIXED CLOSING BRACE ✅)
--------------------------------*/
if (str_starts_with($path, '/tickets')) {

    if (empty($_SESSION['ticketapp_session'])) {
        header('Location:/auth/login');
        exit;
    }

    $user = $_SESSION['ticketapp_session'];
    $tickets = load_json(__DIR__ . '/data/tickets.json');
    $action = $_GET['action'] ?? null;


    /* Create Ticket */
    if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {

        $title = trim($_POST['title'] ?? '');
        $status = $_POST['status'] ?? 'open';

        if (!$title) {
            echo $twig->render('tickets.twig', [
                'tickets' => array_filter($tickets, fn($t) => $t['user'] === $user),
                'error' => 'Title required'
            ]);
            exit;
        }

        if (!in_array($status, ['open', 'in_progress', 'closed'])) {
            echo $twig->render('tickets.twig', [
                'tickets' => array_filter($tickets, fn($t) => $t['user'] === $user),
                'error' => 'Invalid status'
            ]);
            exit;
        }

        $tickets[] = [
            'id' => (string) time(),
            'title' => $title,
            'status' => $status,
            'user' => $user,
            'createdAt' => date('c')
        ];

        save_json(__DIR__ . '/data/tickets.json', $tickets);
        header('Location:/tickets');
        exit;
    }


    /* Delete Ticket */
    if ($action === 'delete') {

        $id = $_GET['id'] ?? '';

        $tickets = array_values(array_filter($tickets, fn($t) => $t['id'] !== $id));
        save_json(__DIR__ . '/data/tickets.json', $tickets);

        header('Location:/tickets');
        exit;
    }


    /* Edit Ticket */
    if ($action === 'edit') {

        $id = $_GET['id'] ?? '';
        $ticket = null;

        foreach ($tickets as $t)
            if ($t['id'] === $id)
                $ticket = $t;

        if (!$ticket) {
            echo $twig->render('tickets.twig', [
                'tickets' => array_filter($tickets, fn($t) => $t['user'] === $user),
                'error' => 'Ticket not found'
            ]);
            exit;
        }

        if ($ticket['user'] !== $user) {
            echo $twig->render('tickets.twig', [
                'tickets' => array_filter($tickets, fn($t) => $t['user'] === $user),
                'error' => 'Unauthorized'
            ]);
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $title = trim($_POST['title'] ?? '');
            $status = $_POST['status'] ?? 'open';

            if (!$title) {
                echo $twig->render('ticket_edit.twig', [
                    'ticket' => $ticket,
                    'error' => 'Title required'
                ]);
                exit;
            }

            if (!in_array($status, ['open', 'in_progress', 'closed'])) {
                echo $twig->render('ticket_edit.twig', [
                    'ticket' => $ticket,
                    'error' => 'Invalid status'
                ]);
                exit;
            }

            foreach ($tickets as &$tt)
                if ($tt['id'] === $id) {
                    $tt['title'] = $title;
                    $tt['status'] = $status;
                    $tt['updatedAt'] = date('c');
                }

            save_json(__DIR__ . '/data/tickets.json', $tickets);
            header('Location:/tickets');
            exit;
        }

        echo $twig->render('ticket_edit.twig', ['ticket' => $ticket]);
        exit;
    }

    // ✅ default tickets page
    echo $twig->render('tickets.twig', [
        'tickets' => array_filter($tickets, fn($t) => $t['user'] === $user)
    ]);
    exit;
}   // ✅ THIS WAS THE MISSING BRACE IN YOUR CODE


/*--------------------------------
| 404 FALLBACK (now works correctly)
--------------------------------*/
http_response_code(404);
echo $twig->render('404.twig');
exit;
