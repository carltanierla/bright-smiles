<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AiFormBotController extends Controller
{
    public function voiceMap(Request $request)
    {
        $request->validate([
            'audio' => 'nullable|file|max:15360', // up to 15MB
            'transcript' => 'nullable|string|max:5000',
            'current_step' => 'nullable|integer|min:1|max:5',
            'current_field' => 'nullable|string|max:120',
            'mode' => 'nullable|string|in:question,correction,freeform',
        ]);

        $apiKey = config('services.openai.key') ?? env('OPENAI_API_KEY');
        if (!$apiKey) {
            return response()->json(['message' => 'OpenAI API key not configured.'], 500);
        }

        // 1. Transcribe voice with OpenAI Whisper if audio is provided
        $transcript = trim((string) $request->input('transcript', ''));

        if ($request->hasFile('audio')) {
            $audioFile = $request->file('audio');
            $whisperResponse = Http::withToken($apiKey)
                ->timeout(60)
                ->attach(
                    'file',
                    file_get_contents($audioFile->getRealPath()),
                    $audioFile->getClientOriginalName() ?: 'recording.webm'
                )
                ->post('https://api.openai.com/v1/audio/transcriptions', [
                    'model' => 'whisper-1',
                    'language' => 'en',
                    'prompt' => 'Orthodontic patient intake form: names, dates of birth, phone numbers, emails, addresses, health insurance, medical conditions, dental history.',
                ]);

            if ($whisperResponse->failed()) {
                return response()->json([
                    'message' => 'Whisper transcription failed.',
                    'details' => $whisperResponse->json(),
                ], 502);
            }

            $transcript = trim((string) $whisperResponse->json('text', ''));
        }

        if ($transcript === '') {
            return response()->json([
                'transcript' => '',
                'reply' => "I didn't catch that. Please try speaking again or type your answer.",
                'updates' => [],
            ]);
        }

        // 2. Map messy speech into clean JSON via gpt-4o-mini Structured Outputs
        $schema = $this->formPatchSchema();

        $contextPayload = [
            'current_step' => $request->input('current_step', 1),
            'current_field' => $request->input('current_field', ''),
            'mode' => $request->input('mode', 'question'),
            'today' => now()->toDateString(),
        ];

        $gptResponse = Http::withToken($apiKey)
            ->timeout(45)
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => 'gpt-4o-mini',
                'temperature' => 0,
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => implode("\n", [
                            'You are a precision data-extraction assistant for Bright Smiles Orthodontics.',
                            'Convert messy spoken or typed user input into clean structured fields matching the schema.',
                            'RULES:',
                            '- Only populate fields explicitly stated or clearly implied by the user; set unmentioned fields to null.',
                            '- Normalize spoken dates to YYYY-MM-DD (e.g., "October 12 2010" -> "2010-10-12").',
                            '- Normalize spoken emails (e.g., "john dot doe at gmail dot com" -> "john.doe@gmail.com").',
                            '- Keep phone numbers/postcodes clean (digits/spaces only).',
                            '- If the user says "no" or "none" to a medical condition, set checked=false. If they say "yes" or mention having a condition, set checked=true and capture details/type.',
                            '- For dental questions, use "Yes" or "No" when answered, and fill *Details when details are given.',
                            '- Provide a short, friendly spoken/chat reply confirming what was captured or asking for clarification if needed.',
                        ]),
                    ],
                    [
                        'role' => 'user',
                        'content' => "Context: " . json_encode($contextPayload) . "\nUser speech/text: " . $transcript,
                    ],
                ],
                'response_format' => [
                    'type' => 'json_schema',
                    'json_schema' => [
                        'name' => 'orthodontic_form_patch',
                        'strict' => true,
                        'schema' => $schema,
                    ],
                ],
            ]);

        if ($gptResponse->failed()) {
            return response()->json([
                'message' => 'Structured extraction failed.',
                'transcript' => $transcript,
                'details' => $gptResponse->json(),
            ], 502);
        }

        $content = $gptResponse->json('choices.0.message.content');
        $parsed = json_decode($content, true);

        return response()->json([
            'transcript' => $transcript,
            'reply' => $parsed['assistantReply'] ?? 'Got it, I have updated the form.',
            'updates' => $parsed['updates'] ?? [],
        ]);
    }

    private function formPatchSchema(): array
    {
        $nullableString = ['type' => ['string', 'null']];
        $nullableBool = ['type' => ['boolean', 'null']];
        $nullableYesNo = ['type' => ['string', 'null'], 'enum' => ['Yes', 'No', null]];

        $addressSchema = [
            'type' => ['object', 'null'],
            'additionalProperties' => false,
            'required' => ['line1', 'line2', 'suburb', 'postCode'],
            'properties' => [
                'line1' => $nullableString,
                'line2' => $nullableString,
                'suburb' => $nullableString,
                'postCode' => $nullableString,
            ],
        ];

        $medicalItem = fn (array $extraProps = []) => [
            'type' => ['object', 'null'],
            'additionalProperties' => false,
            'required' => array_merge(['checked'], array_keys($extraProps)),
            'properties' => array_merge(['checked' => $nullableBool], $extraProps),
        ];

        return [
            'type' => 'object',
            'additionalProperties' => false,
            'required' => ['assistantReply', 'updates'],
            'properties' => [
                'assistantReply' => ['type' => 'string'],
                'updates' => [
                    'type' => 'object',
                    'additionalProperties' => false,
                    'required' => [
                        'firstName', 'lastName', 'sex', 'dob',
                        'financiallyResponsible', 'familialStatus',
                        'mobileNumber', 'email', 'mailingAddress',
                        'generalDentist', 'insurance', 'primaryParty',
                        'secondaryParty', 'medicalHistory', 'allergies',
                        'medications', 'dental', 'additionalNotes',
                    ],
                    'properties' => [
                        'firstName' => $nullableString,
                        'lastName' => $nullableString,
                        'sex' => ['type' => ['string', 'null'], 'enum' => ['Male', 'Female', null]],
                        'dob' => $nullableString,
                        'financiallyResponsible' => $nullableYesNo,
                        'familialStatus' => $nullableString,
                        'mobileNumber' => $nullableString,
                        'email' => $nullableString,
                        'mailingAddress' => $addressSchema,
                        'generalDentist' => $nullableString,
                        'insurance' => [
                            'type' => ['object', 'null'],
                            'additionalProperties' => false,
                            'required' => ['company', 'hospitalCover', 'orthoCover'],
                            'properties' => [
                                'company' => $nullableString,
                                'hospitalCover' => $nullableString,
                                'orthoCover' => $nullableString,
                            ],
                        ],
                        'primaryParty' => [
                            'type' => ['object', 'null'],
                            'additionalProperties' => false,
                            'required' => ['relationship', 'firstName', 'lastName', 'mobile', 'secondaryPhone', 'email', 'address'],
                            'properties' => [
                                'relationship' => $nullableString,
                                'firstName' => $nullableString,
                                'lastName' => $nullableString,
                                'mobile' => $nullableString,
                                'secondaryPhone' => $nullableString,
                                'email' => $nullableString,
                                'address' => $addressSchema,
                            ],
                        ],
                        'secondaryParty' => [
                            'type' => ['object', 'null'],
                            'additionalProperties' => false,
                            'required' => ['relationship', 'firstName', 'lastName', 'mobile', 'secondaryPhone', 'sameAsPrimary', 'email', 'address', 'releaseInfo'],
                            'properties' => [
                                'relationship' => $nullableString,
                                'firstName' => $nullableString,
                                'lastName' => $nullableString,
                                'mobile' => $nullableString,
                                'secondaryPhone' => $nullableString,
                                'sameAsPrimary' => $nullableYesNo,
                                'email' => $nullableString,
                                'address' => $addressSchema,
                                'releaseInfo' => $nullableYesNo,
                            ],
                        ],
                        'medicalHistory' => [
                            'type' => ['object', 'null'],
                            'additionalProperties' => false,
                            'required' => [
                                'heartProblems', 'bloodPressure', 'excessiveBruising', 'anaemia',
                                'hepatitis', 'kidneyDisease', 'diabetes', 'boneDisorders',
                                'jointSwelling', 'epilepsy', 'thyroid', 'tuberculosis',
                                'anxiety', 'cancer', 'chemotherapy', 'transplantedOrgan',
                                'sleepApnoea', 'speechProblems', 'tonsilsRemoved', 'adenoidsRemoved',
                                'nasalObstruction', 'earaches',
                            ],
                            'properties' => [
                                'heartProblems' => $medicalItem(['details' => $nullableString]),
                                'bloodPressure' => $medicalItem(['type' => $nullableString]),
                                'excessiveBruising' => $medicalItem(['details' => $nullableString]),
                                'anaemia' => $medicalItem(['details' => $nullableString]),
                                'hepatitis' => $medicalItem(['details' => $nullableString]),
                                'kidneyDisease' => $medicalItem(['details' => $nullableString]),
                                'diabetes' => $medicalItem(['type' => $nullableString, 'status' => $nullableString]),
                                'boneDisorders' => $medicalItem(['details' => $nullableString]),
                                'jointSwelling' => $medicalItem(['details' => $nullableString]),
                                'epilepsy' => $medicalItem(['details' => $nullableString]),
                                'thyroid' => $medicalItem(['type' => $nullableString, 'details' => $nullableString]),
                                'tuberculosis' => $medicalItem(['details' => $nullableString]),
                                'anxiety' => $medicalItem(['details' => $nullableString]),
                                'cancer' => $medicalItem(['details' => $nullableString]),
                                'chemotherapy' => $medicalItem(['details' => $nullableString]),
                                'transplantedOrgan' => $medicalItem(['details' => $nullableString]),
                                'sleepApnoea' => $medicalItem(['details' => $nullableString]),
                                'speechProblems' => $medicalItem(['therapyHistory' => $nullableString]),
                                'tonsilsRemoved' => $medicalItem(['details' => $nullableString]),
                                'adenoidsRemoved' => $medicalItem(['details' => $nullableString]),
                                'nasalObstruction' => $medicalItem(['details' => $nullableString]),
                                'earaches' => $medicalItem(['details' => $nullableString]),
                            ],
                        ],
                        'allergies' => $nullableString,
                        'medications' => $nullableString,
                        'dental' => [
                            'type' => ['object', 'null'],
                            'additionalProperties' => false,
                            'required' => [
                                'significantInjuries', 'significantInjuriesDetails',
                                'thumbSucking', 'thumbSuckingDetails',
                                'grindTeeth', 'grindTeethDetails',
                                'frequentBlisters', 'frequentBlistersDetails',
                                'extensiveDecay', 'extensiveDecayDetails',
                                'previousExtractions', 'previousExtractionsDetails',
                                'difficultySwallowing', 'difficultySwallowingDetails',
                                'painClicking', 'painClickingDetails',
                                'wisdomTeeth', 'wisdomTeethDetails',
                                'seeDentist', 'lastDentistVisit',
                                'xrays6Months',
                                'seenOrthodontist', 'seenOrthodontistDetails',
                            ],
                            'properties' => [
                                'significantInjuries' => $nullableYesNo,
                                'significantInjuriesDetails' => $nullableString,
                                'thumbSucking' => $nullableYesNo,
                                'thumbSuckingDetails' => $nullableString,
                                'grindTeeth' => $nullableYesNo,
                                'grindTeethDetails' => $nullableString,
                                'frequentBlisters' => $nullableYesNo,
                                'frequentBlistersDetails' => $nullableString,
                                'extensiveDecay' => $nullableYesNo,
                                'extensiveDecayDetails' => $nullableString,
                                'previousExtractions' => $nullableYesNo,
                                'previousExtractionsDetails' => $nullableString,
                                'difficultySwallowing' => $nullableYesNo,
                                'difficultySwallowingDetails' => $nullableString,
                                'painClicking' => $nullableYesNo,
                                'painClickingDetails' => $nullableString,
                                'wisdomTeeth' => $nullableYesNo,
                                'wisdomTeethDetails' => $nullableString,
                                'seeDentist' => $nullableYesNo,
                                'lastDentistVisit' => $nullableString,
                                'xrays6Months' => $nullableYesNo,
                                'seenOrthodontist' => $nullableYesNo,
                                'seenOrthodontistDetails' => $nullableString,
                            ],
                        ],
                        'additionalNotes' => $nullableString,
                    ],
                ],
            ],
        ];
    }
}