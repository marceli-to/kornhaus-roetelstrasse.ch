<?php

namespace App\Http\Requests;

use App\Rules\PhoneNumber;
use App\Support\Lookups;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * A sign-up from the form. Checked as strictly as liegenschaften checks it:
 * the visitor is thanked before the sign-up is forwarded, so anything the
 * intake would refuse has to be caught here.
 */
class SubmitApplicationRequest extends FormRequest
{
	private ?Lookups $lookups = null;

	public function authorize(): bool
	{
		return (bool) config('application.open');
	}

	protected function failedAuthorization()
	{
		throw new HttpResponseException(response()->json([
			'message' => 'Anmeldungen sind derzeit nicht möglich.',
		], 403));
	}

	public function rules(): array
	{
		$rent = $this->lookups()->rentLimits();

		return array_merge(
			[
				'shares_apartment' => ['required', 'boolean'],

				'housing_wish' => ['required', 'array'],
				'housing_wish.earliest_move_in' => ['required', 'date', 'after_or_equal:today'],
				'housing_wish.max_gross_rent' => ['required', 'numeric', 'min:'.$rent['min'], 'max:'.$rent['max']],
				'housing_wish.rooms' => ['required', 'array', 'min:1'],
				'housing_wish.rooms.*' => ['integer', 'distinct', Rule::in($this->slugs('rooms'))],
				'housing_wish.floors' => ['required', 'array', 'min:1'],
				'housing_wish.floors.*' => ['integer', 'distinct', Rule::in($this->slugs('floors'))],
				'housing_wish.exteriors' => ['present', 'array'],
				'housing_wish.exteriors.*' => ['string', 'distinct', Rule::in($this->slugs('exteriors'))],

				'household_info' => ['required', 'array'],
				'household_info.total_persons' => ['required', 'integer', 'min:1', 'max:20'],
				'household_info.adults_count' => ['required', 'integer', 'min:1', 'max:20'],
				'household_info.children_count' => ['required', 'integer', 'min:0', 'max:20'],
				'household_info.all_children_live_constantly' => ['nullable', 'boolean', 'required_unless:household_info.children_count,0'],
				'household_info.has_pets' => ['required', 'boolean'],
				'household_info.pets_description' => [
					'nullable',
					'string',
					'max:200',
					'required_if:household_info.has_pets,true',
					'not_regex:/\b(Hund|Hunde|Dog)\b/i',
				],
				'household_info.has_car' => ['required', 'boolean'],
				'household_info.car_count' => ['nullable', 'required_if:household_info.has_car,true', 'integer', 'min:1', 'max:20'],
				'household_info.needs_parking' => ['nullable', 'required_if:household_info.has_car,true', 'boolean'],
				'household_info.remarks' => ['nullable', 'string', 'max:5000'],

				'children' => ['present', 'array', 'max:20'],
				'children.*.position' => ['required', 'integer', 'min:1', 'distinct'],
				'children.*.birth_year' => ['required', 'integer', 'min:1900', 'max:'.(int) date('Y')],
			],
			$this->applicantRules('main_applicant', isMain: true),
			$this->applicantRules('co_applicant', isMain: false),
		);
	}

	public function messages(): array
	{
		return [
			'household_info.pets_description.not_regex' => 'Hunde sind in den Liegenschaften nicht erlaubt.',
		];
	}

	public function withValidator(ValidatorContract $validator): void
	{
		$validator->after(function (ValidatorContract $validator) {
			$data = $validator->getData();

			$total = $data['household_info']['total_persons'] ?? null;
			$adults = $data['household_info']['adults_count'] ?? null;
			$childrenCount = $data['household_info']['children_count'] ?? null;
			$children = $data['children'] ?? [];

			if (is_int($total) && is_int($adults) && is_int($childrenCount) && $total !== $adults + $childrenCount) {
				$validator->errors()->add(
					'household_info.total_persons',
					'Die Gesamtzahl muss der Summe von Erwachsenen und Kindern entsprechen.'
				);
			}

			if (is_int($childrenCount) && is_array($children) && count($children) !== $childrenCount) {
				$validator->errors()->add(
					'children',
					"Es müssen genau {$childrenCount} Kindereinträge vorhanden sein."
				);
			}
		});
	}

	protected function failedValidation(ValidatorContract $validator)
	{
		throw new HttpResponseException(response()->json([
			'message' => 'Validation failed',
			'errors' => $validator->errors(),
		], 422));
	}

	private function applicantRules(string $prefix, bool $isMain): array
	{
		$required = $isMain ? 'required' : 'required_with:'.$prefix;
		$nationality = $this->input("$prefix.nationality");
		$nonSwissRequired = ($this->input($prefix) !== null && is_string($nationality) && $nationality !== 'CH')
			? ['required']
			: [];

		$rules = [
			$prefix => [$isMain ? 'required' : 'nullable', 'array'],

			"$prefix.salutation" => [$required, 'string', Rule::in($this->slugs('salutations'))],
			"$prefix.first_name" => [$required, 'string', 'max:100'],
			"$prefix.last_name" => [$required, 'string', 'max:100'],
			"$prefix.birth_date" => [$required, 'date', 'before_or_equal:'.now()->subYears(16)->toDateString()],
			"$prefix.marital_status" => [$required, 'string', Rule::in($this->slugs('marital_statuses'))],
			"$prefix.nationality" => [$required, 'string', Rule::in($this->slugs('nationalities'))],
			"$prefix.place_of_origin" => ['nullable', 'string', 'max:100', "required_if:$prefix.nationality,CH"],
			"$prefix.residence_permit" => array_merge($nonSwissRequired, ['nullable', 'string', Rule::in($this->slugs('residence_permits'))]),
			"$prefix.swiss_residence_since" => array_merge($nonSwissRequired, ['nullable', 'date', 'before_or_equal:today']),
			"$prefix.mobile_phone" => [$required, 'string', 'max:30', new PhoneNumber()],
			"$prefix.landline_phone" => ['nullable', 'string', 'max:30', new PhoneNumber()],
			"$prefix.email" => [$required, 'email', 'max:255'],
			"$prefix.occupation" => [$required, 'string', 'max:200'],
			"$prefix.employment_status" => [$required, 'string', Rule::in($this->slugs('employment_statuses'))],
			"$prefix.debt_enforcement_last_2y" => [$required, 'boolean'],

			"$prefix.employer" => ['nullable', 'array', "required_if:$prefix.employment_status,employed"],
			"$prefix.employer.name" => ["required_with:$prefix.employer", 'string', 'max:200'],
			"$prefix.employer.workload_percent" => ["required_with:$prefix.employer", 'integer', 'min:1', 'max:100'],
			"$prefix.employer.annual_income_bracket" => ["required_with:$prefix.employer", 'string', Rule::in($this->slugs('income_brackets'))],

			"$prefix.current_housing" => [$required, 'array'],
			"$prefix.current_housing.tenant_role" => [$required, 'string', Rule::in($this->slugs('tenant_roles'))],
			"$prefix.current_housing.terminated_by_landlord" => [$required, 'boolean'],
			"$prefix.current_housing.termination_reason" => ['nullable', 'string', 'max:1000', "required_if:$prefix.current_housing.terminated_by_landlord,true"],
			"$prefix.current_housing.landlord_name" => [$required, 'string', 'max:200'],
			"$prefix.current_housing.landlord_contact_person" => ['nullable', 'string', 'max:200'],
			"$prefix.current_housing.landlord_phone" => ['nullable', 'string', 'max:30', new PhoneNumber()],
		];

		if ($isMain) {
			$rules["$prefix.street"] = ['required', 'string', 'max:200'];
			$rules["$prefix.street_number"] = ['nullable', 'string', 'max:20'];
			$rules["$prefix.postal_code"] = ['required', 'string', 'max:10'];
			$rules["$prefix.city"] = ['required', 'string', 'max:100'];
		} else {
			$rules["$prefix.relationship_to_main"] = [$required, 'string', Rule::in($this->slugs('relationships'))];
			$rules["$prefix.same_address_as_main"] = [$required, 'boolean'];
			$rules["$prefix.street"] = ['nullable', 'string', 'max:200', "required_if:$prefix.same_address_as_main,false"];
			$rules["$prefix.street_number"] = ['nullable', 'string', 'max:20'];
			$rules["$prefix.postal_code"] = ['nullable', 'string', 'max:10', "required_if:$prefix.same_address_as_main,false"];
			$rules["$prefix.city"] = ['nullable', 'string', 'max:100', "required_if:$prefix.same_address_as_main,false"];
		}

		return $rules;
	}

	private function slugs(string $key): array
	{
		return $this->lookups()->slugs($key);
	}

	/**
	 * Without the choices nothing can be checked, so nothing is accepted
	 */
	private function lookups(): Lookups
	{
		if ($this->lookups) {
			return $this->lookups;
		}

		$lookups = app(Lookups::class);

		try {
			$lookups->all();
		} catch (Throwable $e) {
			report($e);

			throw new HttpResponseException(response()->json([
				'message' => 'Das Anmeldeformular ist momentan nicht verfügbar.',
			], 503));
		}

		return $this->lookups = $lookups;
	}
}
