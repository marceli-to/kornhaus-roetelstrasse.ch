<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitApplicationRequest;
use App\Jobs\ForwardApplication;
use App\Support\ApplicationStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class ApplicationController extends Controller
{
	public function store(SubmitApplicationRequest $request, ApplicationStore $store): JsonResponse
	{
		$payload = $request->validated();

		$payload['estate'] = config('application.estate');
		foreach (['rooms', 'floors'] as $key) {
			$payload['housing_wish'][$key] = array_map('intval', $payload['housing_wish'][$key]);
		}
		$payload['housing_wish']['exteriors'] ??= [];

		$payload['submission_id'] = (string) Str::ulid();
		$payload['submitted_meta'] = [
			'ip' => $request->ip(),
			'user_agent' => substr((string) $request->userAgent(), 0, 512),
			'submitted_at' => now()->toIso8601String(),
		];

		// Kept on disk before the queue sees it, so a broken queue loses nothing
		$store->store($payload);

		ForwardApplication::dispatch($payload);

		return response()->json(['submission_id' => $payload['submission_id']]);
	}
}
