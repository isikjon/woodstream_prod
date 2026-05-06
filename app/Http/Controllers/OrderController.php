<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Manager;
use App\Models\Request as OrderRequest;
use App\Services\DutyRosterService;
use App\Services\TelegramService;
use Illuminate\Support\Facades\Validator;

class OrderController extends Controller
{
    protected $telegramService;
    
    public function __construct(TelegramService $telegramService)
    {
        $this->telegramService = $telegramService;
    }
    
    public function index()
    {
        $managers = Manager::active()->ordered()->get();
        return view('order.index', compact('managers'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'required|integer|min:1',
            'name' => 'required|string|max:255',
            'phone' => 'required|string|min:10|max:20',
            'email' => 'nullable|email|max:255',
        ], [
            'product_id.required' => 'Необходимо указать товар',
            'product_id.integer' => 'Некорректный идентификатор товара',
            'product_id.min' => 'Некорректный идентификатор товара',
            'name.required' => 'Поле "Имя" обязательно для заполнения',
            'name.string' => 'Поле "Имя" должно быть текстом',
            'name.max' => 'Поле "Имя" не должно превышать 255 символов',
            'phone.required' => 'Поле "Телефон" обязательно для заполнения',
            'phone.string' => 'Поле "Телефон" должно быть текстом',
            'phone.min' => 'Поле "Телефон" должно содержать не менее 10 символов',
            'phone.max' => 'Поле "Телефон" не должно превышать 20 символов',
            'email.email' => 'Проверьте правильность ввода электронной почты',
            'email.max' => 'Поле "Электронная почта" не должно превышать 255 символов',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $dutyData = app(DutyRosterService::class)->getDuty();
        $managerId = $dutyData['manager_id'] ?? null;

        $order = OrderRequest::create([
            'client_id' => 0,
            'product_id' => $request->product_id,
            'offer' => $request->name . ' - ' . $request->phone . ($request->email ? ' (' . $request->email . ')' : ''),
            'status' => 'new',
            'manager_id' => $managerId,
            'comment' => 'Заявка с сайта: ' . $request->name . ', тел: ' . $request->phone . ($request->email ? ', email: ' . $request->email : ''),
        ]);

        $this->telegramService->sendOrderNotification([
            'name' => $request->name,
            'phone' => $request->phone,
            'email' => $request->email,
            'product_id' => $request->product_id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Заявка успешно отправлена'
        ]);
    }
}
