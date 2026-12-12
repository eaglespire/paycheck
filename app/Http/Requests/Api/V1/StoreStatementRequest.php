<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\UploadStatus;
use App\Enums\UploadType;
use App\Models\BankAccount;
use App\Models\Business;
use App\Models\Upload;
use App\Rules\UnlockedPdf;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

/**
 * A bank statement PDF and the account it's for.
 */
class StoreStatementRequest extends FormRequest
{
    /**
     * Only the owner and the accountant can upload statements.
     */
    public function authorize(): Response
    {
        return Gate::inspect('manageStatements', $this->business());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'bank_account' => ['required', 'string', 'max:26'],
            'file' => ['required', 'file', 'mimes:pdf', 'max:'.config()->integer('statements.max_upload_kb'), new UnlockedPdf],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bank_account.required' => __('Choose the account this statement is for.'),
            'file.required' => __('Choose the statement PDF to upload.'),
            'file.file' => __('The file didn’t upload. Please try again.'),
            'file.uploaded' => __('The file didn’t upload. Please try again.'),
            'file.mimes' => __('Choose a PDF file.'),
            'file.max' => __('The file is too large. Statements can be up to :size MB.', ['size' => intdiv(config()->integer('statements.max_upload_kb'), 1024)]),
        ];
    }

    /**
     * The account must be a naira account on this business, the same file
     * can't be uploaded twice, and the plan's monthly allowance must not be used up.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $bankAccount = $this->bankAccount();

                if ($bankAccount === null) {
                    $validator->errors()->add('bank_account', __('Choose one of this business’s accounts.'));

                    return;
                }

                if (! $bankAccount->bank->supportsStatementImport()) {
                    $validator->errors()->add('bank_account', __('Only naira account statements can be read for now.'));

                    return;
                }

                if ($this->alreadyUploaded() !== null) {
                    return;
                }

                $limit = $this->business()->statementUploadsPerMonth();

                if ($limit !== null && $this->business()->statementUploadsThisMonth() >= $limit) {
                    $validator->errors()->add('file', trans_choice(
                        'You’ve used the :count statement upload in your plan this month. More become available on the 1st.|You’ve used all :count statement uploads in your plan this month. More become available on the 1st.',
                        $limit,
                    ));
                }
            },
        ];
    }

    /**
     * Get the business the statement is being uploaded to.
     */
    public function business(): Business
    {
        $business = $this->route('business');

        abort_unless($business instanceof Business, 404);

        return $business;
    }

    /**
     * Get the chosen bank account, if it belongs to the business.
     */
    public function bankAccount(): ?BankAccount
    {
        return once(fn (): ?BankAccount => $this->business()->bankAccounts()
            ->with('bank')
            ->where('ulid', $this->string('bank_account')->value())
            ->first());
    }

    /**
     * Get the uploaded PDF.
     */
    public function statementFile(): UploadedFile
    {
        $file = $this->file('file');

        abort_unless($file instanceof UploadedFile, 422);

        return $file;
    }

    /**
     * Get the earlier upload of this exact file, if there is one that wasn't
     * deleted and didn't fail to read.
     */
    public function alreadyUploaded(): ?Upload
    {
        return once(fn (): ?Upload => $this->business()->uploads()
            ->where('type', UploadType::BankStatement)
            ->where('sha256', hash_file('sha256', $this->statementFile()->getRealPath()))
            ->where('status', '!=', UploadStatus::Failed)
            ->first());
    }
}
