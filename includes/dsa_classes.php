<?php
/**
 * PING - DSA Implementations
 * This file contains the Data Structures and Algorithms used behind the scenes.
 * Mapped to Course Outcomes (CLO1, CLO2, CLO3)
 */

// ==========================================
// PHASE 1 / CLO1: Linear Data Structures Implementation
// ==========================================

// 1. Linked List Node (for data storage)
class RequestNode {
    public $data;
    public $next;
    public function __construct($data) {
        $this->data = $data;
        $this->next = null;
    }
}

// 2. Singly Linked List with Insert, Delete, and Traverse
class RequestLinkedList {
    private $head = null;
    
    // Operation: Insert
    public function add($data) {
        $newNode = new RequestNode($data);
        if ($this->head == null) {
            $this->head = $newNode;
        } else {
            $current = $this->head;
            while ($current->next != null) {
                $current = $current->next;
            }
            $current->next = $newNode;
        }
    }
    
    // Operation: Delete
    public function delete($id) {
        if ($this->head == null) return false;
        
        if (is_array($this->head->data) && isset($this->head->data['id']) && $this->head->data['id'] == $id) {
            $this->head = $this->head->next;
            return true;
        } elseif ($this->head->data == $id) {
            $this->head = $this->head->next;
            return true;
        }
        
        $current = $this->head;
        while ($current->next != null) {
            $matches = false;
            if (is_array($current->next->data) && isset($current->next->data['id']) && $current->next->data['id'] == $id) {
                $matches = true;
            } elseif ($current->next->data == $id) {
                $matches = true;
            }
            
            if ($matches) {
                $current->next = $current->next->next;
                return true;
            }
            $current = $current->next;
        }
        return false;
    }
    
    // Operation: Traverse
    public function toArray() {
        $result = [];
        $current = $this->head;
        while ($current != null) {
            $result[] = $current->data;
            $current = $current->next;
        }
        return $result;
    }
}

// 3. Stack Implemented Using Linked List
class LinkedListStack {
    private $top = null;
    private $size = 0;
    
    public function push($data) {
        $newNode = new RequestNode($data);
        $newNode->next = $this->top;
        $this->top = $newNode;
        $this->size++;
    }
    
    public function pop() {
        if ($this->isEmpty()) return null;
        $data = $this->top->data;
        $this->top = $this->top->next;
        $this->size--;
        return $data;
    }
    
    public function peek() {
        return $this->top ? $this->top->data : null;
    }
    
    public function isEmpty() {
        return $this->top == null;
    }
    
    public function getSize() {
        return $this->size;
    }
}

// 4. Queue Implemented Using Linked List
class LinkedListQueue {
    private $front = null;
    private $rear = null;
    private $size = 0;
    
    public function enqueue($data) {
        $newNode = new RequestNode($data);
        if ($this->rear == null) {
            $this->front = $this->rear = $newNode;
        } else {
            $this->rear->next = $newNode;
            $this->rear = $newNode;
        }
        $this->size++;
    }
    
    public function dequeue() {
        if ($this->isEmpty()) return null;
        $data = $this->front->data;
        $this->front = $this->front->next;
        if ($this->front == null) {
            $this->rear = null;
        }
        $this->size--;
        return $data;
    }
    
    public function isEmpty() {
        return $this->front == null;
    }
    
    public function getSize() {
        return $this->size;
    }
}

// Standard RequestQueue (wrapper for workflow compatibility)
class RequestQueue {
    private $queue;
    public function __construct() {
        $this->queue = new LinkedListQueue();
    }
    public function enqueue($request) {
        $this->queue->enqueue($request);
    }
    public function dequeue() {
        return $this->queue->dequeue();
    }
    public function isEmpty() {
        return $this->queue->isEmpty();
    }
}

// Standard PriorityStack (wrapper for workflow compatibility)
class PriorityStack {
    private $stack;
    public function __construct() {
        $this->stack = new LinkedListStack();
    }
    public function push($item) {
        $this->stack->push($item);
    }
    public function pop() {
        return $this->stack->pop();
    }
    public function isEmpty() {
        return $this->stack->isEmpty();
    }
}

// 5. Stack for Simple Expression Handling (Basic Level)
// Evaluates postfix or priority arithmetic expressions, e.g. "20 30 + 2 *" => 100
class ExpressionEvaluator {
    public static function evaluatePostfix($expression) {
        $stack = new LinkedListStack();
        $tokens = preg_split('/\s+/', trim($expression));
        
        foreach ($tokens as $token) {
            if ($token === '') continue;
            if (is_numeric($token)) {
                $stack->push(floatval($token));
            } elseif (in_array($token, ['+', '-', '*', '/'])) {
                $b = $stack->pop();
                $a = $stack->pop();
                if ($a === null || $b === null) return 0;
                
                switch ($token) {
                    case '+': $stack->push($a + $b); break;
                    case '-': $stack->push($a - $b); break;
                    case '*': $stack->push($a * $b); break;
                    case '/': $stack->push($b != 0 ? $a / $b : 0); break;
                }
            }
        }
        return $stack->isEmpty() ? 0 : $stack->pop();
    }
    
    // Validates balanced brackets in expressions (standard stack demonstration)
    public static function areBracketsBalanced($expr) {
        $stack = new LinkedListStack();
        $length = strlen($expr);
        for ($i = 0; $i < $length; $i++) {
            $ch = $expr[$i];
            if ($ch === '(' || $ch === '{' || $ch === '[') {
                $stack->push($ch);
            } elseif ($ch === ')' || $ch === '}' || $ch === ']') {
                if ($stack->isEmpty()) return false;
                $top = $stack->pop();
                if (($ch === ')' && $top !== '(') ||
                    ($ch === '}' && $top !== '{') ||
                    ($ch === ']' && $top !== '[')) {
                    return false;
                }
            }
        }
        return $stack->isEmpty();
    }
}

// ==========================================
// PHASE 2 / CLO2: Hierarchical and Graph Structures
// ==========================================

// 1. Binary Tree (Service Structure Organization)
class TreeNode {
    public $service;
    public $left;
    public $right;
    public function __construct($service) {
        $this->service = $service;
        $this->left = null;
        $this->right = null;
    }
}

class ServiceTree {
    public $root = null;
    
    public function insertLevelOrder($arr, $i, $n) {
        $root = null;
        if ($i < $n) {
            $root = new TreeNode($arr[$i]);
            $root->left = $this->insertLevelOrder($arr, 2 * $i + 1, $n);
            $root->right = $this->insertLevelOrder($arr, 2 * $i + 2, $n);
        }
        return $root;
    }
    
    // In-order Traversal (Left, Root, Right)
    public function inOrder($root, &$result) {
        if ($root != null) {
            $this->inOrder($root->left, $result);
            $result[] = $root->service;
            $this->inOrder($root->right, $result);
        }
    }
    
    // Pre-order Traversal (Root, Left, Right)
    public function preOrder($root, &$result) {
        if ($root != null) {
            $result[] = $root->service;
            $this->preOrder($root->left, $result);
            $this->preOrder($root->right, $result);
        }
    }
    
    // Post-order Traversal (Left, Right, Root)
    public function postOrder($root, &$result) {
        if ($root != null) {
            $this->postOrder($root->left, $result);
            $this->postOrder($root->right, $result);
            $result[] = $root->service;
        }
    }
}

// 2. Binary Search Tree (Fast Request Lookup)
class BSTNode {
    public $requestNumber;
    public $requestData;
    public $left = null;
    public $right = null;
    
    public function __construct($requestNumber, $requestData) {
        $this->requestNumber = $requestNumber;
        $this->requestData = $requestData;
    }
}

class RequestBST {
    public $root = null;
    
    public function insert($requestNumber, $requestData) {
        $this->root = $this->_insert($this->root, $requestNumber, $requestData);
    }
    
    private function _insert($node, $requestNumber, $requestData) {
        if ($node == null) {
            return new BSTNode($requestNumber, $requestData);
        }
        if (strcmp($requestNumber, $node->requestNumber) < 0) {
            $node->left = $this->_insert($node->left, $requestNumber, $requestData);
        } else if (strcmp($requestNumber, $node->requestNumber) > 0) {
            $node->right = $this->_insert($node->right, $requestNumber, $requestData);
        }
        return $node;
    }
    
    public function search($requestNumber) {
        return $this->_search($this->root, $requestNumber);
    }
    
    private function _search($node, $requestNumber) {
        if ($node == null || $node->requestNumber == $requestNumber) {
            return $node ? $node->requestData : null;
        }
        if (strcmp($requestNumber, $node->requestNumber) < 0) {
            return $this->_search($node->left, $requestNumber);
        }
        return $this->_search($node->right, $requestNumber);
    }
}

// 3. Graph Representation & Traversals (Adjacency List, BFS, DFS)
class SupportGraph {
    private $adjacencyList = [];
    
    public function addEdge($u, $v) {
        if (!isset($this->adjacencyList[$u])) $this->adjacencyList[$u] = [];
        $this->adjacencyList[$u][] = $v;
    }
    
    public function getAdjacencyList() {
        return $this->adjacencyList;
    }
    
    // BFS traversal to find shortest escalation path
    public function findEscalationPath($startNode, $targetNode) {
        $visited = [];
        $queue = new SplQueue();
        $queue->enqueue([$startNode]);
        
        while (!$queue->isEmpty()) {
            $path = $queue->dequeue();
            $node = $path[count($path) - 1];
            
            if ($node === $targetNode) {
                return $path;
            }
            
            if (!isset($visited[$node])) {
                $visited[$node] = true;
                if (isset($this->adjacencyList[$node])) {
                    foreach ($this->adjacencyList[$node] as $neighbor) {
                        $newPath = $path;
                        $newPath[] = $neighbor;
                        $queue->enqueue($newPath);
                    }
                }
            }
        }
        return [];
    }
    
    // DFS traversal for deep department inspection
    public function dfs($startNode, &$visited = [], &$result = []) {
        $visited[$startNode] = true;
        $result[] = $startNode;
        if (isset($this->adjacencyList[$startNode])) {
            foreach ($this->adjacencyList[$startNode] as $neighbor) {
                if (!isset($visited[$neighbor])) {
                    $this->dfs($neighbor, $visited, $result);
                }
            }
        }
        return $result;
    }
}

// ==========================================
// PHASE 3 / CLO2: Searching and Sorting Operations
// ==========================================

class SearchSort {
    // 1. Linear Search (Keyword search in subjects and descriptions)
    public static function linearSearch($requests, $keyword) {
        $results = [];
        $keyword = strtolower($keyword);
        foreach ($requests as $req) {
            if (strpos(strtolower($req['subject']), $keyword) !== false || 
                strpos(strtolower($req['description']), $keyword) !== false ||
                strpos(strtolower($req['request_number']), $keyword) !== false) {
                $results[] = $req;
            }
        }
        return $results;
    }
    
    // 2. Binary Search (Search in already ordered array by specific key)
    public static function binarySearch($sortedArray, $targetValue, $key) {
        $low = 0;
        $high = count($sortedArray) - 1;
        while ($low <= $high) {
            $mid = floor(($low + $high) / 2);
            if ($sortedArray[$mid][$key] == $targetValue) {
                return $sortedArray[$mid];
            }
            if ($sortedArray[$mid][$key] < $targetValue) {
                $low = $mid + 1;
            } else {
                $high = $mid - 1;
            }
        }
        return null;
    }
    
    // 3. Merge Sort (Sorting by created date - Newest First)
    public static function mergeSortDateDesc($arr) {
        if (count($arr) <= 1) return $arr;
        $mid = floor(count($arr) / 2);
        $left = array_slice($arr, 0, $mid);
        $right = array_slice($arr, $mid);
        
        $left = self::mergeSortDateDesc($left);
        $right = self::mergeSortDateDesc($right);
        
        return self::mergeDateDesc($left, $right);
    }
    
    private static function mergeDateDesc($left, $right) {
        $result = [];
        $i = 0; $j = 0;
        while ($i < count($left) && $j < count($right)) {
            if (strtotime($left[$i]['created_at']) >= strtotime($right[$j]['created_at'])) {
                $result[] = $left[$i++];
            } else {
                $result[] = $right[$j++];
            }
        }
        while ($i < count($left)) $result[] = $left[$i++];
        while ($j < count($right)) $result[] = $right[$j++];
        return $result;
    }
    
    // 4. Insertion Sort (Sorting by Priority)
    public static function insertionSortPriority($arr) {
        $priorityMap = ['Critical' => 1, 'High' => 2, 'Medium' => 3, 'Low' => 4];
        
        for ($i = 1; $i < count($arr); $i++) {
            $keyItem = $arr[$i];
            $keyVal = isset($priorityMap[$keyItem['current_priority']]) ? $priorityMap[$keyItem['current_priority']] : 5;
            $j = $i - 1;
            
            while ($j >= 0 && (isset($priorityMap[$arr[$j]['current_priority']]) ? $priorityMap[$arr[$j]['current_priority']] : 5) > $keyVal) {
                $arr[$j + 1] = $arr[$j];
                $j = $j - 1;
            }
            $arr[$j + 1] = $keyItem;
        }
        return $arr;
    }
}

// ==========================================
// PHASE 4 / CLO3: Basic Algorithmic Problem Solving
// ==========================================

// Technique A: Greedy Technique - Smart Workload Balancing
// Strategy: At each step, choose the eligible agent with the minimum current active workload
class AssignmentEngine {
    public static function recommendAgent($availableAgents, $serviceId) {
        $bestAgent = null;
        $minWorkload = PHP_INT_MAX;
        
        foreach ($availableAgents as $agent) {
            // Check if agent supports the required service
            if (isset($agent['services']) && in_array($serviceId, $agent['services'])) {
                if ($agent['active_requests'] < $minWorkload) {
                    $minWorkload = $agent['active_requests'];
                    $bestAgent = $agent;
                }
            }
        }
        
        return $bestAgent;
    }
}

// Technique B: Dynamic Programming - 0/1 Knapsack Shift Capacity Optimization
// Problem: Given an agent's available daily work shift hours (capacity) and a list of tickets,
// each requiring estimated hours (weight) and having a priority reward score (value),
// select the subset of tickets that maximizes the total priority score resolved.
class TicketResolutionDP {
    public static function optimizeDailySchedule($tickets, $capacityHours) {
        $n = count($tickets);
        $W = intval($capacityHours);
        
        // DP table [n+1][W+1]
        $dp = array_fill(0, $n + 1, array_fill(0, $W + 1, 0));
        
        for ($i = 1; $i <= $n; $i++) {
            $ticket = $tickets[$i - 1];
            $w = intval($ticket['estimated_hours']);
            $v = intval($ticket['priority_score']);
            
            for ($weight = 0; $weight <= $W; $weight++) {
                if ($w <= $weight) {
                    $dp[$i][$weight] = max($dp[$i - 1][$weight], $v + $dp[$i - 1][$weight - $w]);
                } else {
                    $dp[$i][$weight] = $dp[$i - 1][$weight];
                }
            }
        }
        
        // Backtrack to find the optimal set of tickets selected
        $selectedTickets = [];
        $res = $dp[$n][$W];
        $w = $W;
        for ($i = $n; $i > 0 && $res > 0; $i--) {
            if ($res != $dp[$i - 1][$w]) {
                $selectedTickets[] = $tickets[$i - 1];
                $res -= intval($tickets[$i - 1]['priority_score']);
                $w -= intval($tickets[$i - 1]['estimated_hours']);
            }
        }
        
        return [
            'max_priority_score' => $dp[$n][$W],
            'selected_tickets' => array_reverse($selectedTickets)
        ];
    }
}
?>
