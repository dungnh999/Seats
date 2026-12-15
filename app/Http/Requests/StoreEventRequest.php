<?php
namespace App\Http\Requests;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
class StoreEventRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    protected function prepareForValidation(): void { if(is_string($this->title)) $this->merge(['title'=>trim($this->title)]); }
    public function rules(): array { return ['title'=>['required','string','max:255'],'date'=>['required','date_format:Y-m-d'],'time'=>['required','date_format:H:i'],'capacity'=>['required','integer','between:1,10000']]; }
    public function after(): array { return [function(Validator $v){ if(!$v->errors()->hasAny(['date','time']) && $this->startsAt()->lessThanOrEqualTo(CarbonImmutable::now('UTC'))) $v->errors()->add('date','The event must start in the future.'); }]; }
    public function startsAt(): CarbonImmutable { return CarbonImmutable::createFromFormat('!Y-m-d H:i',$this->input('date').' '.$this->input('time'),config('app.display_timezone'))->utc(); }
}
