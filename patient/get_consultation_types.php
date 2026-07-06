<?php
header("Content-Type: application/json; charset=UTF-8");

echo json_encode([
    "status" => "success",
    "data" => [
        [
            "type" => "Chat",
            "icon" => "💬",
            "label" => "Text Chat Consultation",
            "description" => "Instant messaging with your doctor",
            "price" => "TZS 25,000",
            "available" => true
        ],
        [
            "type" => "Video",
            "icon" => "📹",
            "label" => "Video Consultation",
            "description" => "Face-to-face video call with your doctor",
            "price" => "TZS 35,000",
            "available" => true
        ],
        [
            "type" => "Voice",
            "icon" => "📞",
            "label" => "Voice Call Consultation",
            "description" => "Audio call with your doctor",
            "price" => "TZS 30,000",
            "available" => true
        ]
    ]
]);
?>