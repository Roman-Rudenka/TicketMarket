<?php
class TicketController {
    private $ticketModel;
    private $auth;

    public function __construct($db) {
        $this->ticketModel = new TicketModel($db);
        $this->auth = new Auth($db);
    }

    private function sendResponse($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data, JSON_PRETTY_PRINT);
        exit;
    }

    private function validateTicketData($data) {
        $errors = [];

        if (!isset($data['event_id']) || !is_numeric($data['event_id'])) {
            $errors[] = "Event ID is required and must be numeric";
        }
        if (!isset($data['type']) || empty(trim($data['type']))) {
            $errors[] = "Type is required";
        }
        if (!isset($data['price']) || !is_numeric($data['price']) || $data['price'] <= 0) {
            $errors[] = "Price is required and must be a positive number";
        }
        if (!isset($data['available_quantity']) || !is_numeric($data['available_quantity']) || $data['available_quantity'] < 0) {
            $errors[] = "Available quantity is required and must be a non-negative number";
        }

        return $errors;
    }

    private function authenticate() {
        $api_key = $this->auth->getApiKeyFromHeader();
        $user_id = $this->auth->validateApiKey($api_key);
        
        if (!$user_id) {
            $this->sendResponse([
                'success' => false,
                'message' => 'Unauthorized - Invalid or missing API key'
            ], 401);
        }
        return $user_id;
    }

    public function handleRequest() {
        $method = $_SERVER['REQUEST_METHOD'];
        $path = $_SERVER['REQUEST_URI'];
        
        // Убираем базовый путь если есть
        $base_path = '/tickets-api';
        if (strpos($path, $base_path) === 0) {
            $path = substr($path, strlen($base_path));
        }

        // Обработка preflight CORS запросов
        if ($method === 'OPTIONS') {
            $this->sendResponse(['success' => true]);
        }

        // Аутентификация для всех защищенных endpoints
        $user_id = $this->authenticate();

        // Маршрутизация
        if (preg_match('#^/api/tickets/(\d+)$#', $path, $matches)) {
            $ticket_id = (int)$matches[1];
            
            switch ($method) {
                case 'GET':
                    $this->getTicket($ticket_id);
                    break;
                case 'PUT':
                    $this->updateTicket($ticket_id);
                    break;
                case 'DELETE':
                    $this->deleteTicket($ticket_id);
                    break;
                default:
                    $this->sendResponse([
                        'success' => false,
                        'message' => 'Method not allowed'
                    ], 405);
            }
        } elseif ($path === '/api/tickets' || $path === '/api/tickets/') {
            switch ($method) {
                case 'GET':
                    $this->getAllTickets();
                    break;
                case 'POST':
                    $this->createTicket();
                    break;
                default:
                    $this->sendResponse([
                        'success' => false,
                        'message' => 'Method not allowed'
                    ], 405);
            }
        } else {
            $this->sendResponse([
                'success' => false,
                'message' => 'Endpoint not found'
            ], 404);
        }
    }

    private function getAllTickets() {
        try {
            $stmt = $this->ticketModel->readAll();
            $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $this->sendResponse([
                'success' => true,
                'data' => $tickets,
                'count' => count($tickets)
            ]);
        } catch (Exception $e) {
            $this->sendResponse([
                'success' => false,
                'message' => 'Failed to retrieve tickets',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    private function getTicket($id) {
        try {
            $ticket = $this->ticketModel->readOne($id);
            
            if ($ticket) {
                $this->sendResponse([
                    'success' => true,
                    'data' => $ticket
                ]);
            } else {
                $this->sendResponse([
                    'success' => false,
                    'message' => 'Ticket not found'
                ], 404);
            }
        } catch (Exception $e) {
            $this->sendResponse([
                'success' => false,
                'message' => 'Failed to retrieve ticket',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    private function createTicket() {
        try {
            $input = json_decode(file_get_contents("php://input"), true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->sendResponse([
                    'success' => false,
                    'message' => 'Invalid JSON data: ' . json_last_error_msg()
                ], 400);
            }

            if (!$input) {
                $this->sendResponse([
                    'success' => false,
                    'message' => 'No data provided'
                ], 400);
            }

            $errors = $this->validateTicketData($input);
            if (!empty($errors)) {
                $this->sendResponse([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $errors
                ], 400);
            }

            $ticket_id = $this->ticketModel->create($input);
            
            if ($ticket_id) {
                $this->sendResponse([
                    'success' => true,
                    'message' => 'Ticket created successfully',
                    'ticket_id' => $ticket_id
                ], 201);
            } else {
                $this->sendResponse([
                    'success' => false,
                    'message' => 'Failed to create ticket'
                ], 500);
            }
        } catch (Exception $e) {
            $this->sendResponse([
                'success' => false,
                'message' => 'Failed to create ticket',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    private function updateTicket($id) {
        try {
            // Проверяем существование билета
            if (!$this->ticketModel->exists($id)) {
                $this->sendResponse([
                    'success' => false,
                    'message' => 'Ticket not found'
                ], 404);
            }

            $input = json_decode(file_get_contents("php://input"), true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->sendResponse([
                    'success' => false,
                    'message' => 'Invalid JSON data: ' . json_last_error_msg()
                ], 400);
            }

            if (!$input) {
                $this->sendResponse([
                    'success' => false,
                    'message' => 'No data provided'
                ], 400);
            }

            $errors = $this->validateTicketData($input);
            if (!empty($errors)) {
                $this->sendResponse([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $errors
                ], 400);
            }

            if ($this->ticketModel->update($id, $input)) {
                $this->sendResponse([
                    'success' => true,
                    'message' => 'Ticket updated successfully'
                ]);
            } else {
                $this->sendResponse([
                    'success' => false,
                    'message' => 'Failed to update ticket'
                ], 500);
            }
        } catch (Exception $e) {
            $this->sendResponse([
                'success' => false,
                'message' => 'Failed to update ticket',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    private function deleteTicket($id) {
        try {
            // Проверяем существование билета
            if (!$this->ticketModel->exists($id)) {
                $this->sendResponse([
                    'success' => false,
                    'message' => 'Ticket not found'
                ], 404);
            }

            if ($this->ticketModel->delete($id)) {
                $this->sendResponse([
                    'success' => true,
                    'message' => 'Ticket deleted successfully'
                ]);
            } else {
                $this->sendResponse([
                    'success' => false,
                    'message' => 'Failed to delete ticket'
                ], 500);
            }
        } catch (Exception $e) {
            $this->sendResponse([
                'success' => false,
                'message' => 'Failed to delete ticket',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
?>