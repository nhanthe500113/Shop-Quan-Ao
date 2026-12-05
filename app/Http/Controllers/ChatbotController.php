<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Services\Chatbot\ProductSearchService;

class ChatbotController
{
    public function handleChat(Request $request)
    {
        $userMessage = $request->input('message');
        $history = $request->input('history', []);

        Log::info('Chatbot Request Received', ['message' => $userMessage]);

        $apiKey = env('GEMINI_API_KEY');
        if (!$apiKey) {
            return $this->fallbackResponse($userMessage, 'Lỗi cấu hình hệ thống (Thiếu API Key).');
        }

        // 1. Xác định xem câu hỏi có phải là câu chào hỏi thông thường hay không
        $isGeneralConversation = $this->isGeneralConversation($userMessage);
        $productContext = "\n[DỮ LIỆU THỰC TẾ TỪ CỬA HÀNG REDCHERRY]:\n";
        $searchResult = null; // Initialize searchResult

        if (!$isGeneralConversation) { // Chỉ tìm kiếm sản phẩm nếu KHÔNG phải là câu chào hỏi
            // Nếu không phải câu chào hỏi, thì có thể liên quan đến sản phẩm, tiến hành tìm kiếm
            $searchService = new ProductSearchService();
            $searchResult = $searchService->search($userMessage);

            if ($searchResult['type'] === 'category_count') {
                $productContext .= "- Danh mục '" . $searchResult['category_name'] . "' hiện có " . $searchResult['count'] . " sản phẩm.\n";
            } else {
                $foundProducts = array_merge($searchResult['products'], $searchResult['newest']);
                if (empty($foundProducts)) {
                    $productContext .= "- Không tìm thấy sản phẩm nào phù hợp với từ khóa trong database.\n";
                } else {
                    foreach ($foundProducts as $p) {
                        $productContext .= sprintf(
                            "- %s | Giá: %sđ | Tình trạng: %s | Mô tả: %s\n",
                            $p['name'],
                            number_format($p['price'], 0, ',', '.'),
                            $p['stock'] > 0 ? "Còn hàng ({$p['stock']})" : "Hết hàng",
                            $p['description']
                        );
                    }
                }
            }
        } else {
            $productContext = "\n[KHÔNG CÓ DỮ LIỆU SẢN PHẨM ĐƯỢC TRUY VẤN]:\n"; // Không truyền dữ liệu sản phẩm
        }

        // 1. Định hình tính cách cốt lõi cho AI (System Instruction)
        $systemInstruction = "Bạn là RedCherry AI - trợ lý tư vấn thời trang số, đại diện cho thương hiệu quần áo RedCherry. "
            . "Tính cách: Nhiệt tình, có gu thẩm mỹ cao, trẻ trung, thân thiện và lịch sự. Thường dùng icon cá tính (🍒, ✨, 🧥). "
            . "Nhiệm vụ: Tư vấn phối đồ, gợi ý trang phục đi chơi, đi làm, dạo phố dựa trên yêu cầu của khách hàng. "
            . "QUY TẮC: Bạn phải trả lời DỰA TRÊN DỮ LIỆU THỰC TẾ được cung cấp dưới đây. "
            . "Quy tắc trả lời: Ngắn gọn, súc tích, luôn dùng tiếng Việt.";

        if (!$isGeneralConversation) { // Nếu KHÔNG phải câu chào hỏi, thì áp dụng quy tắc về sản phẩm
            $systemInstruction .= " Bạn phải trả lời DỰA TRÊN DỮ LIỆU THỰC TẾ được cung cấp dưới đây. Nếu dữ liệu thực tế nói 'Không tìm thấy sản phẩm', hãy trả lời lịch sự: 'Hiện tại RedCherry chưa có sản phẩm phù hợp với yêu cầu của bạn. Bạn có muốn tham khảo các mẫu khác không? 🍒'. TUYỆT ĐỐI KHÔNG tự bịa ra tên sản phẩm hoặc giá tiền không có trong dữ liệu." . $productContext;
        } else {
            $systemInstruction .= " Bạn không có dữ liệu sản phẩm để tham khảo. Hãy trả lời câu hỏi của người dùng một cách tự nhiên, thân thiện và không đề cập đến việc tìm kiếm sản phẩm nếu không được hỏi.";
        }


        // 2. Định dạng lại lịch sử chat theo đúng cấu trúc yêu cầu của Gemini API
        $contents = [];
        foreach ($history as $chat) {
            // Gemini API nhận role là 'user' hoặc 'model'
            $role = ($chat['sender'] === 'user') ? 'user' : 'model';
            $contents[] = [
                'role' => $role,
                'parts' => [['text' => $chat['text']]]
            ];
        }

        // Đảm bảo tin nhắn mới nhất của user nằm ở cuối danh sách contents
       if (
            empty($contents) ||
            end($contents)['role'] !== 'user'
        ) {
            $contents[] = [
                'role' => 'user',
                'parts' => [
                    ['text' => $userMessage]
                ]
            ];
        }
        
        try {
            // 3. Gọi REST API của Gemini (Sửa thành gemini-1.5-flash là model ổn định nhất)
           $apiUrl = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=" . $apiKey;

            $payload = [
                'contents' => $contents,
                'system_instruction' => [
                    'parts' => [['text' => $systemInstruction]]
                ],
                'generationConfig' => [
                    'temperature' => 0.7,
                    'maxOutputTokens' => 400
                ]
            ];

            Log::info('Gemini API Request', ['url' => $apiUrl, 'payload' => $payload]);

            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post($apiUrl, $payload);

            if ($response->successful()) {
                $result = $response->json();
                Log::info('Gemini API Success', ['response' => $result]);
                
                // Lấy chuỗi văn bản phản hồi từ cấu trúc JSON của Gemini
                $aiReply = $result['candidates'][0]['content']['parts'][0]['text'] ?? 'Mình chưa hiểu ý bạn lắm, bạn nói rõ hơn được không? 🍒';

                return response()->json([
                    'success' => true,
                    'reply' => trim($aiReply)
                ]);
            }

            Log::error('Gemini API Failed', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);

            return $this->fallbackResponse($userMessage, 'AI đang bận.', $isGeneralConversation);

        } catch (\Exception $e) {
            Log::error('Chatbot Exception', ['message' => $e->getMessage()]);
            return $this->fallbackResponse($userMessage, $e->getMessage(), $isGeneralConversation);
        }
    }

    /**
     * Trả về kết quả trực tiếp từ DB nếu Gemini lỗi
     */
   
    private function fallbackResponse($userMessage, $errorReason = '', bool $isGeneralConversation = false)
    {
        if (!$isGeneralConversation) { // Nếu KHÔNG phải câu chào hỏi, thì cố gắng trả về sản phẩm
            $searchService = new ProductSearchService();
            $searchResult = $searchService->search($userMessage);

            $reply = "Hiện tại hệ thống AI đang bảo trì một chút, nhưng RedCherry vẫn tìm thấy các sản phẩm phù hợp cho bạn: \n\n";

            if ($searchResult['type'] === 'category_count') {
                $reply .= "Danh mục '" . $searchResult['category_name'] . "' đang có " . $searchResult['count'] . " sản phẩm ✨.";
            } else {
                $found = array_merge($searchResult['products'], $searchResult['newest']);
                if (empty($found)) {
                    $reply = "Rất tiếc, RedCherry hiện chưa có sản phẩm nào phù hợp với yêu cầu của bạn. Bạn thử tìm từ khóa khác nhé! 🍒";
                } else {
                    foreach (array_slice($found, 0, 3) as $p) {
                        $reply .= "Sản phẩm: " . $p['name'] . "\nGiá: " . number_format($p['price'], 0, ',', '.') . "đ\n";
                    }
                    $reply .= "\nBạn có thể xem chi tiết trong phần Sản Phẩm nhé! ✨";
                }
            }
        } else {
            // Nếu là câu chào hỏi, trả về một câu trả lời chung chung
            $reply = "Chào bạn! Hệ thống AI của RedCherry đang bận một chút. Bạn có thể thử lại sau hoặc hỏi về các sản phẩm của chúng tôi nhé! 🍒";
        }

        return response()->json([
            'success' => true, // Trả về true để frontend hiển thị nội dung fallback
            'reply' => $reply,
            'debug_error' => $errorReason // Chỉ dùng để dev kiểm tra
        ]);
    }

    /**
     * Nhận diện các câu chào hỏi, tạm biệt hoặc các câu hỏi chung chung.
     */
    private function isGeneralConversation(string $message): bool
    {
        $message = mb_strtolower(trim($message));

        $generalKeywords = [
            'chào', 'hello', 'hi', 'xin chào', 'alo', 'bạn là ai', 'cảm ơn', 'tạm biệt', 'bye', 'goodbye',
            'cảm ơn bạn', 'cám ơn', 'cám ơn bạn', 'ai vậy', 'bạn tên gì', 'xin lỗi', 'sorry',
            'không có gì', 'không sao', 'không có gì đâu', 'không sao đâu',
        ];

        foreach ($generalKeywords as $keyword) {
            // Kiểm tra nếu tin nhắn chính xác là từ khóa, hoặc bắt đầu bằng từ khóa và theo sau là khoảng trắng/dấu câu
            if ($message === $keyword ||
                mb_strpos($message, $keyword . ' ') === 0 ||
                mb_strpos($message, $keyword . '.') === 0 ||
                mb_strpos($message, $keyword . '!') === 0 ||
                mb_strpos($message, $keyword . '?') === 0
            ) {
                return true;
            }
        }

        // Kiểm tra thêm các từ/cụm từ ngắn, phổ biến
        if (in_array($message, ['vâng', 'ừ', 'ok', 'được', 'tốt', 'hay', 'không'])) {
            return true;
        }

        return false;
    }
}
