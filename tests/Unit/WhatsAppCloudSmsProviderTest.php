<?php

namespace Tests\Unit;

use App\Modules\Identity\Otp\Adapters\LogSmsProvider;
use App\Modules\Identity\Otp\Adapters\WhatsAppCloudSmsProvider;
use App\Modules\Identity\Otp\Contracts\SmsProvider;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppCloudSmsProviderTest extends TestCase
{
    public function test_returns_false_when_credentials_are_missing(): void
    {
        Http::fake();
        config()->set('services.whatsapp.access_token', null);
        config()->set('services.whatsapp.phone_number_id', null);

        $provider = new WhatsAppCloudSmsProvider;

        $this->assertFalse($provider->sendOtp('+201106286723', '123456'));
        Http::assertNothingSent();
    }

    public function test_sends_hello_world_template_without_parameters(): void
    {
        Http::fake([
            'https://graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.test']]], 200),
        ]);

        config()->set('services.whatsapp', [
            'access_token' => 'test-token',
            'phone_number_id' => '1535430222987451',
            'api_version' => 'v25.0',
            'mode' => 'template',
            'template_name' => 'hello_world',
            'template_language' => 'en_US',
            'template_include_button' => false,
        ]);

        $provider = new WhatsAppCloudSmsProvider;
        $sent = $provider->sendOtp('+201106286723', '654321');

        $this->assertTrue($sent);

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://graph.facebook.com/v25.0/1535430222987451/messages'
                && $request->hasHeader('Authorization', 'Bearer test-token')
                && $request['messaging_product'] === 'whatsapp'
                && $request['to'] === '201106286723'
                && $request['type'] === 'template'
                && $request['template']['name'] === 'hello_world'
                && $request['template']['language']['code'] === 'en_US'
                && ! isset($request['template']['components']);
        });
    }

    public function test_sends_auth_template_with_code_and_copy_button(): void
    {
        Http::fake([
            'https://graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.test']]], 200),
        ]);

        config()->set('services.whatsapp', [
            'access_token' => 'test-token',
            'phone_number_id' => '1535430222987451',
            'api_version' => 'v25.0',
            'mode' => 'template',
            'template_name' => 'otp_verification',
            'template_language' => 'en_US',
            'template_include_button' => true,
        ]);

        $provider = new WhatsAppCloudSmsProvider;
        $sent = $provider->sendOtp('00201106286723', '987654');

        $this->assertTrue($sent);

        Http::assertSent(function (Request $request): bool {
            $components = $request['template']['components'] ?? [];

            return $request['to'] === '201106286723'
                && $request['template']['name'] === 'otp_verification'
                && ($components[0]['type'] ?? null) === 'body'
                && ($components[0]['parameters'][0]['text'] ?? null) === '987654'
                && ($components[1]['type'] ?? null) === 'button'
                && ($components[1]['sub_type'] ?? null) === 'url'
                && ($components[1]['parameters'][0]['text'] ?? null) === '987654';
        });
    }

    public function test_sends_text_message_when_mode_is_text(): void
    {
        Http::fake([
            'https://graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.test']]], 200),
        ]);

        config()->set('services.whatsapp', [
            'access_token' => 'test-token',
            'phone_number_id' => '1535430222987451',
            'api_version' => 'v25.0',
            'mode' => 'text',
        ]);

        $provider = new WhatsAppCloudSmsProvider;
        $sent = $provider->sendOtp('+201106286723', '112233');

        $this->assertTrue($sent);

        Http::assertSent(function (Request $request): bool {
            return $request['type'] === 'text'
                && $request['to'] === '201106286723'
                && str_contains($request['text']['body'] ?? '', '112233');
        });
    }

    public function test_returns_false_when_meta_api_returns_error(): void
    {
        Http::fake([
            'https://graph.facebook.com/*' => Http::response(['error' => ['message' => 'Invalid OAuth access token']], 401),
        ]);

        config()->set('services.whatsapp', [
            'access_token' => 'expired-token',
            'phone_number_id' => '1535430222987451',
            'api_version' => 'v25.0',
            'mode' => 'template',
            'template_name' => 'hello_world',
            'template_language' => 'en_US',
        ]);

        $provider = new WhatsAppCloudSmsProvider;

        $this->assertFalse($provider->sendOtp('+201106286723', '123456'));
    }

    public function test_container_resolves_sms_provider_from_otp_driver_config(): void
    {
        config()->set('services.otp.driver', 'log');
        $this->assertInstanceOf(LogSmsProvider::class, app(SmsProvider::class));

        config()->set('services.otp.driver', 'whatsapp');
        $this->assertInstanceOf(WhatsAppCloudSmsProvider::class, app(SmsProvider::class));
    }
}
