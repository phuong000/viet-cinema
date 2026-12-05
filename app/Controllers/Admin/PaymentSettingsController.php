<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Services\Booking\PaymentMode;
use App\Services\Booking\PaymentSettings;

final class PaymentSettingsController extends AdminController
{
    private const PATH = '/admin/payment-settings';

    public function __construct(private readonly PaymentSettings $settings = new PaymentSettings())
    {
    }

    public function form(Request $request): Response
    {
        $profile = $this->settings->current();
        $draft = $profile;
        $problem = null;
        if ($request->method === 'POST') {
            $input = $request->all();
            $upload = $_FILES['bank_qr'] ?? null;
            try {
                $this->settings->save($input, is_array($upload) ? $upload : null);
                return $this->saved(self::PATH, 'Đã lưu cài đặt thanh toán.');
            } catch (\InvalidArgumentException|\DomainException $error) {
                $problem = $error->getMessage();
                foreach (['bank', 'account', 'holder', 'instructions'] as $field) {
                    $draft[$field] = $request->input($field);
                }
                $draft['bank_enabled'] = ($input['bank_enabled'] ?? null) === '1';
                $draft['cash_enabled'] = ($input['cash_enabled'] ?? null) === '1';
            }
        }
        return $this->admin('admin/sales/payment-settings', [
            'title' => 'Cài đặt thanh toán', 'profile' => $profile, 'draft' => $draft, 'problem' => $problem,
            'manualEnabled' => PaymentMode::manualEnabled(), 'manualTest' => PaymentMode::manualTest(),
            'action' => self::PATH,
        ], $problem === null ? 200 : 422);
    }

    public function qr(Request $request): Response
    {
        return $this->settings->qr($this->settings->current());
    }
}
