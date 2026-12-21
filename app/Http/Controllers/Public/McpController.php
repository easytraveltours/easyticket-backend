<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class McpController extends Controller
{
    private const SERVER_INFO = ['name' => 'easyticket-pakistan', 'title' => 'EasyTicket Pakistan', 'version' => '1.0.0'];

    private function toolDefinitions(): array
    {
        $emptySchema = ['type' => 'object', 'properties' => new \\stdClass(), 'additionalProperties' => false];

        return [
            ['name' => 'get_company_information', 'description' => 'Get EasyTicket Pakistan public company contact information and business address.', 'inputSchema' => $emptySchema],
            ['name' => 'list_public_pages', 'description' => 'List public EasyTicket website pages and their URLs.', 'inputSchema' => $emptySchema],
            ['name' => 'get_flight_search_url', 'description' => 'Get the public EasyTicket flight search page URL. This tool does not search live fares or create bookings.', 'inputSchema' => $emptySchema],
        ];
    }

    public function __invoke(Request $request): Response
    {
        $message = $request->all();
        $id = $message['id'] ?? null;
        $method = $message['method'] ?? '';

        if (str_starts_with($method, 'notifications/')) {
            return response()->noContent(202);
        }

        if ($method === 'initialize') {
            return response()->json(['jsonrpc' => '2.0', 'id' => $id, 'result' => [
                'protocolVersion' => '2025-06-18',
                'capabilities' => ['tools' => (object) []],
                'serverInfo' => self::SERVER_INFO,
                'instructions' => 'EasyTicket provides public company information and website navigation tools. Live fare searches, reservations, ticketing, payments and account operations must be completed in the secure EasyTicket application.',
            ]]);
        }

        if ($method === 'ping') {
            return response()->json(['jsonrpc' => '2.0', 'id' => $id, 'result' => (object) []]);
        }

        if ($method === 'tools/list') {
            return response()->json(['jsonrpc' => '2.0', 'id' => $id, 'result' => ['tools' => $this->toolDefinitions()]]);
        }

        if ($method === 'tools/call') {
            $name = data_get($message, 'params.name');
            $result = match ($name) {
                'get_company_information' => ['name' => 'EasyTicket Pakistan', 'website' => 'https://easyticket.com.pk/', 'email' => 'info@easyticket.com.pk', 'telephone' => '+92 51 280 1199', 'address' => 'ISE Towers, 55-B Jinnah Avenue, Blue Area, Islamabad, Pakistan'],
                'list_public_pages' => [
                    ['title' => 'Home', 'url' => 'https://easyticket.com.pk/'],
                    ['title' => 'Flight Search', 'url' => 'https://easyticket.com.pk/flights'],
                    ['title' => 'Become an Agent', 'url' => 'https://easyticket.com.pk/become-agent'],
                    ['title' => 'About', 'url' => 'https://easyticket.com.pk/about'],
                    ['title' => 'Contact', 'url' => 'https://easyticket.com.pk/contact'],
                    ['title' => 'B2B Services', 'url' => 'https://easyticket.com.pk/b2b-services'],
                    ['title' => 'Destinations', 'url' => 'https://easyticket.com.pk/destinations'],
                    ['title' => 'Blog', 'url' => 'https://easyticket.com.pk/blog'],
                ],
                'get_flight_search_url' => ['url' => 'https://easyticket.com.pk/flights', 'note' => 'Open the website to check live availability and fares. No booking is created by this tool.'],
                default => null,
            };

            if ($result === null) {
                return response()->json(['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => -32602, 'message' => 'Unknown tool name.']]);
            }

            return response()->json(['jsonrpc' => '2.0', 'id' => $id, 'result' => [
                'content' => [['type' => 'text', 'text' => json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)]],
                'isError' => false,
            ]]);
        }

        return response()->json(['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => -32601, 'message' => 'Method not found.']]);
    }
}
