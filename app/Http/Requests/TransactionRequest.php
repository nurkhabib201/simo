<?php
namespace App\Http\Requests;
use App\Models\Transaction;
use App\Support\CashierPayment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
class TransactionRequest extends FormRequest {
    public function authorize(): bool { return true; }
    public function rules(): array {
        $rx = 'nullable|numeric|between:-30,30';
        return array_merge(['customer_id'=>'required|exists:customers,id',
            'frame_id'=>'nullable|exists:products,id','lens_id'=>'nullable|exists:products,id',
            'accessory_id'=>'nullable|exists:products,id',
            'transaction_date'=>'required|date','pickup_date'=>'nullable|date|after_or_equal:transaction_date',
            'discount'=>'nullable|numeric|min:0','paid_amount'=>'nullable|numeric|min:0',
            // 'kartu' = metode lama, dipetakan ke 'edc' oleh CashierPayment.
            'payment_method'=>['nullable', Rule::in([...array_keys(Transaction::PAYMENT_METHODS), 'kartu'])],
            'od_sph'=>$rx,'od_cyl'=>$rx,'od_axis'=>'nullable|integer|between:0,180','od_add'=>$rx,
            'os_sph'=>$rx,'os_cyl'=>$rx,'os_axis'=>'nullable|integer|between:0,180','os_add'=>$rx,
            'pd'=>'nullable|numeric|between:30,90','notes'=>'nullable|string|max:2000'],
            CashierPayment::rules());
    }
    public function messages(): array {
        return ['customer_id.required'=>'Pelanggan wajib dipilih.','customer_id.exists'=>'Pelanggan tidak ditemukan.',
            'transaction_date.required'=>'Tanggal transaksi wajib diisi.',
            'pickup_date.after_or_equal'=>'Tanggal ambil tidak boleh sebelum tanggal transaksi.',
            'od_axis.between'=>'AXIS OD harus antara 0 sampai 180.','os_axis.between'=>'AXIS OS harus antara 0 sampai 180.',
            'pd.between'=>'PD harus antara 30 sampai 90 mm.',
            'payment_method.in'=>'Metode pembayaran tidak valid. Pilih Tunai, QRIS, EDC Bank, atau Transfer.',
            'cash_received.numeric'=>'Uang diterima harus berupa angka.',
            'cash_received.min'=>'Uang diterima tidak boleh negatif.',
            'qris_amount.numeric'=>'Nominal QRIS harus berupa angka.',
            'edc_amount.numeric'=>'Nominal EDC harus berupa angka.',
            'transfer_amount.numeric'=>'Nominal transfer harus berupa angka.'];
    }
}
