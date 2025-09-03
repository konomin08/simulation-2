<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ゲストが使える想定
    }

    public function rules(): array
    {
        return [
            'email'    => ['required','string'],   // 形式チェックは要件にないので必須だけ
            'password' => ['required','string'],
        ];
    }

    public function messages(): array
    {
        return [
            // 1) 未入力
            'email.required'    => 'メールアドレスを入力してください',
            'password.required' => 'パスワードを入力してください',
        ];
    }
}
