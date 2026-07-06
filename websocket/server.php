<?php
// websocket/server.php - Simple WebSocket Server (No Composer)

error_reporting(E_ALL);
set_time_limit(0);
ob_implicit_flush();

$address = '0.0.0.0';
$port = 8080;

echo "========================================\n";
echo "🚀 Simple WebSocket server running on $address:$port\n";
echo "📡 ws://localhost:8080\n";
echo "========================================\n";

// Create socket
$server = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
socket_set_option($server, SOL_SOCKET, SO_REUSEADDR, 1);
socket_bind($server, $address, $port);
socket_listen($server);

$clients = array($server);
$users = array(); // userId => socket
$calls = array(); // callId => data

while (true) {
    $read = $clients;
    $write = null;
    $except = null;
    
    if (socket_select($read, $write, $except, 0, 10000) === false) {
        echo "❌ Socket select failed\n";
        break;
    }
    
    if (in_array($server, $read)) {
        $newClient = socket_accept($server);
        if ($newClient !== false) {
            $clients[] = $newClient;
            echo "✅ New client connected\n";
            
            $response = json_encode([
                'event' => 'connected',
                'message' => 'Connected to WebSocket server'
            ]);
            socket_write($newClient, encodeFrame($response));
        }
        unset($read[array_search($server, $read)]);
    }
    
    foreach ($read as $client) {
        $data = socket_read($client, 1024);
        
        if ($data === false || $data === '') {
            // Client disconnected
            $index = array_search($client, $clients);
            if ($index !== false) {
                unset($clients[$index]);
                foreach ($users as $userId => $userClient) {
                    if ($userClient === $client) {
                        unset($users[$userId]);
                        echo "❌ User $userId disconnected\n";
                        break;
                    }
                }
                socket_close($client);
                echo "❌ Client disconnected\n";
            }
            continue;
        }
        
        // Decode WebSocket frame
        $decoded = decodeFrame($data);
        if ($decoded) {
            $message = json_decode($decoded, true);
            if ($message) {
                handleMessage($client, $message, $users, $calls);
            }
        }
    }
}

socket_close($server);

// ============================================
// WebSocket Frame Functions - FIXED
// ============================================

function encodeFrame($payload, $opcode = 'text') {
    $frameHead = array();
    $payloadLength = strlen($payload);
    
    if ($opcode === 'text') {
        $frameHead[0] = 129;
    }
    
    if ($payloadLength <= 125) {
        $frameHead[1] = $payloadLength;
    } elseif ($payloadLength <= 65535) {
        $frameHead[1] = 126;
        $frameHead[2] = ($payloadLength >> 8) & 255;
        $frameHead[3] = $payloadLength & 255;
    } else {
        $frameHead[1] = 127;
        for ($i = 7; $i >= 0; $i--) {
            $frameHead[$i + 2] = ($payloadLength >> ($i * 8)) & 255;
        }
    }
    
    $frame = '';
    foreach ($frameHead as $byte) {
        $frame .= chr($byte);
    }
    $frame .= $payload;
    
    return $frame;
}

function decodeFrame($data) {
    $length = strlen($data);
    if ($length < 2) return false;
    
    $index = 0;
    
    // ✅ Read FIN and opcode
    $fin = ord($data[$index]) & 0x80;
    $opcode = ord($data[$index]) & 0x0F;
    $index++;
    
    // ✅ Check if this is a close frame
    if ($opcode === 0x8) {
        return false;
    }
    
    // ✅ Read mask and payload length
    $mask = ord($data[$index]) & 0x80;
    $payloadLength = ord($data[$index]) & 0x7F;
    $index++;
    
    // ✅ Extended payload length
    if ($payloadLength === 126) {
        if ($length < $index + 2) return false;
        $payloadLength = ord($data[$index]) << 8 | ord($data[$index + 1]);
        $index += 2;
    } elseif ($payloadLength === 127) {
        return false; // 64-bit not supported
    }
    
    // ✅ Get masking key (if present)
    $maskingKey = '';
    if ($mask) {
        if ($length < $index + 4) return false;
        $maskingKey = substr($data, $index, 4);
        $index += 4;
    }
    
    // ✅ Ensure we have enough data
    if ($length < $index + $payloadLength) {
        return false;
    }
    
    // ✅ Decode payload
    $payload = '';
    for ($i = 0; $i < $payloadLength; $i++) {
        $pos = $index + $i;
        if ($mask && $maskingKey !== '') {
            $payload .= chr(ord($data[$pos]) ^ ord($maskingKey[$i % 4]));
        } else {
            $payload .= $data[$pos];
        }
    }
    
    return $payload;
}

// ============================================
// Message Handler
// ============================================

function handleMessage($client, $data, &$users, &$calls) {
    $event = $data['event'] ?? null;
    echo "📡 Event: $event\n";
    
    if ($event === 'authenticate' || $event === 'force_register') {
        $userId = $data['userId'] ?? null;
        $role = $data['role'] ?? null;
        $name = $data['name'] ?? 'User';
        
        if ($userId) {
            $users[$userId] = $client;
            echo "✅ User $name ($role) registered, ID: $userId\n";
            echo "📋 Registered users: " . implode(', ', array_keys($users)) . "\n";
            
            sendToClient($client, 'auth_success', [
                'userId' => $userId,
                'role' => $role
            ]);
        }
    }
    
    if ($event === 'initiate_video_call' || $event === 'incoming_call') {
        $callerId = $data['callerId'] ?? null;
        $calleeId = $data['calleeId'] ?? null;
        $callerName = $data['callerName'] ?? 'Patient';
        $roomName = $data['roomName'] ?? 'room_' . uniqid();
        $appointmentId = $data['appointmentId'] ?? null;
        $callId = $data['callId'] ?? 'call_' . time();
        
        echo "========================================\n";
        echo "📞📞📞 VIDEO CALL\n";
        echo "📞 From: $callerName (ID: $callerId)\n";
        echo "📞 To: Doctor $calleeId\n";
        echo "📞 Room: $roomName\n";
        echo "========================================\n";
        
        // Store call
        $calls[$callId] = [
            'callerId' => $callerId,
            'calleeId' => $calleeId,
            'roomName' => $roomName,
            'appointmentId' => $appointmentId
        ];
        
        // Find doctor
        $doctorClient = $users[$calleeId] ?? null;
        
        if ($doctorClient) {
            echo "✅ Doctor found! Sending call...\n";
            
            sendToClient($doctorClient, 'incoming_call', [
                'callId' => $callId,
                'appointmentId' => $appointmentId,
                'callerId' => $callerId,
                'callerName' => $callerName,
                'roomName' => $roomName
            ]);
            
            sendToClient($client, 'call_ringing', [
                'callId' => $callId,
                'message' => 'Calling doctor...'
            ]);
            
            echo "✅ Call sent to doctor\n";
        } else {
            echo "❌ Doctor not found\n";
            echo "📋 Registered users: " . implode(', ', array_keys($users)) . "\n";
            
            sendToClient($client, 'call_error', [
                'message' => 'Doctor is not online'
            ]);
        }
    }
    
    if ($event === 'call.accept') {
        $callId = $data['callId'] ?? null;
        $doctorId = $data['doctorId'] ?? null;
        $roomName = $data['roomName'] ?? null;
        
        $call = $calls[$callId] ?? null;
        if ($call) {
            $patientId = $call['callerId'];
            $patientClient = $users[$patientId] ?? null;
            
            if ($patientClient) {
                echo "✅ Call $callId accepted by doctor $doctorId\n";
                
                sendToClient($patientClient, 'call_accepted', [
                    'callId' => $callId,
                    'roomName' => $roomName,
                    'doctorId' => $doctorId
                ]);
            }
        }
    }
    
    if ($event === 'call.reject') {
        $callId = $data['callId'] ?? null;
        $reason = $data['reason'] ?? 'Doctor declined';
        
        $call = $calls[$callId] ?? null;
        if ($call) {
            $patientId = $call['callerId'];
            $patientClient = $users[$patientId] ?? null;
            
            if ($patientClient) {
                echo "❌ Call $callId rejected\n";
                
                sendToClient($patientClient, 'call_rejected', [
                    'callId' => $callId,
                    'reason' => $reason
                ]);
            }
            unset($calls[$callId]);
        }
    }
    
    if ($event === 'end_call') {
        $callId = $data['callId'] ?? null;
        $endedBy = $data['endedBy'] ?? 'unknown';
        $duration = $data['duration'] ?? 0;
        
        $call = $calls[$callId] ?? null;
        if ($call) {
            $patientId = $call['callerId'];
            $calleeId = $call['calleeId'];
            
            $patientClient = $users[$patientId] ?? null;
            $doctorClient = $users[$calleeId] ?? null;
            
            $endData = [
                'callId' => $callId,
                'endedBy' => $endedBy,
                'duration' => $duration
            ];
            
            if ($patientClient) sendToClient($patientClient, 'call_ended', $endData);
            if ($doctorClient) sendToClient($doctorClient, 'call_ended', $endData);
            
            echo "📞 Call $callId ended\n";
            unset($calls[$callId]);
        }
    }
    
    if ($event === 'call.cancel') {
        $callId = $data['callId'] ?? null;
        $call = $calls[$callId] ?? null;
        
        if ($call) {
            $calleeId = $call['calleeId'];
            $doctorClient = $users[$calleeId] ?? null;
            
            if ($doctorClient) {
                sendToClient($doctorClient, 'call_cancelled', [
                    'callId' => $callId
                ]);
            }
            unset($calls[$callId]);
            echo "❌ Call $callId cancelled\n";
        }
    }
    
    if ($event === 'test_event') {
        $userId = $data['userId'] ?? null;
        echo "🧪 Test event from: $userId\n";
        
        sendToClient($client, 'test_response', [
            'received' => true,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    }
}

function sendToClient($client, $event, $data = []) {
    $payload = json_encode(array_merge(['event' => $event], $data));
    $encoded = encodeFrame($payload);
    socket_write($client, $encoded);
}