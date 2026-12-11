<template>
  <div class="fixed bottom-6 right-6 z-50 flex flex-col items-end font-sans">
    <!-- Toggle Button (Bailey Mascot) -->
    <button
      @click="toggleChat"
      class="group relative flex h-20 w-20 items-center justify-center transition-all duration-300 hover:scale-110 hover:rotate-3 focus:outline-none focus:ring-4 focus:ring-sky-300/50 rounded-full"
      aria-label="Toggle BrightSmile Voice Assistant"
    >
      <!-- Bailey Mascot Image -->
      <img
        src="/images/bailey/bailey.png"
        alt="Bailey the Mascot"
        class="h-full w-full object-contain drop-shadow-xl transition-transform duration-300 group-hover:scale-105"
      />

      <!-- Voice / Pinging Indicator when closed -->
      <div
        v-if="!isOpen"
        class="absolute -top-1 -right-1 flex h-6 w-6 items-center justify-center rounded-full bg-[#0E84D8] text-white shadow-lg border-2 border-white"
      >
        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-[#1FA8F0] opacity-50"></span>
        <svg class="h-3.5 w-3.5 relative z-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z" />
        </svg>
      </div>

      <!-- Close icon badge when chat is open -->
      <div
        v-else
        class="absolute -top-1 -right-1 flex h-6 w-6 items-center justify-center rounded-full bg-red-500 text-white shadow-lg border-2 border-white transition-all duration-300 scale-105"
      >
        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
        </svg>
      </div>
    </button>

    <!-- Chatbot Window -->
    <transition name="chat-slide">
      <div
        v-if="isOpen"
        class="mt-3 flex h-[640px] w-[380px] sm:w-[450px] flex-col overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-2xl transition-all duration-300"
      >
        <!-- Header -->
        <div class="bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] p-4 text-white">
          <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
              <div class="relative flex h-10 w-10 items-center justify-center rounded-full bg-white/20">
                <svg class="h-5 w-5 text-white animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
                <span class="absolute bottom-0 right-0 h-2.5 w-2.5 rounded-full border-2 border-[#0E84D8] bg-green-400"></span>
              </div>
              <div>
                <h3 class="font-bold text-sm leading-tight">BrightSmile Form Assistant</h3>
                <p class="text-xs text-sky-100 flex items-center gap-1">
                  Voice & Speech Enabled
                  <span v-if="isListening" class="inline-block h-1.5 w-1.5 rounded-full bg-red-400 animate-ping"></span>
                </p>
              </div>
            </div>
            <div class="flex items-center gap-2">
              <button
                @click="toggleMute"
                class="p-1.5 rounded-full hover:bg-white/10 transition"
                :title="isMuted ? 'Unmute voice reading' : 'Mute voice reading'"
              >
                <svg v-if="isMuted" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" />
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2" />
                </svg>
                <svg v-else class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" />
                </svg>
              </button>
              <button @click="resetConversation" class="p-1.5 rounded-full hover:bg-white/10 transition" title="Restart Form Assistant">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 1121.21 15.89M21 21v-5h-.581" />
                </svg>
              </button>
            </div>
          </div>
          <!-- Progress bar -->
          <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-white/20">
            <div
              class="h-full bg-white transition-all duration-300"
              :style="{ width: `${completionPercentage}%` }"
            ></div>
          </div>
          <div class="mt-1 flex justify-between text-[10px] text-sky-100">
            <span>Progress: {{ completionPercentage }}%</span>
            <span>Question {{ currentQuestionIndex + 1 }} of {{ totalQuestions }}</span>
          </div>
        </div>

        <!-- Messages Area -->
        <div ref="messageContainer" class="flex-1 overflow-y-auto bg-slate-50 p-4 space-y-3.5">
          <!-- Welcome message -->
          <div class="flex items-start gap-2.5">
            <div class="flex h-7 w-7 items-center justify-center rounded-full bg-sky-100 text-[#0E84D8]">🤖</div>
            <div class="max-w-[80%] rounded-2xl rounded-tl-none bg-white p-3 text-sm text-slate-800 shadow-sm border border-slate-100">
              Hello! I'm your Bright Smiles orthodontic assistant. I will guide you step-by-step through Patient Details, Health Insurance, Medical History, and Dental History. You can talk or type!
            </div>
          </div>

          <!-- Message History -->
          <div v-for="(msg, idx) in messages" :key="idx" class="flex flex-col">
            <div :class="['flex items-start gap-2.5 my-1.5', msg.sender === 'user' ? 'justify-end' : '']">
              <div v-if="msg.sender === 'bot'" class="flex h-7 w-7 items-center justify-center rounded-full bg-sky-100 text-[#0E84D8]">🤖</div>
              <div
                :class="[
                  'max-w-[80%] rounded-2xl p-3 text-sm shadow-sm',
                  msg.sender === 'user'
                    ? 'rounded-tr-none bg-[#0E84D8] text-white'
                    : 'rounded-tl-none bg-white text-slate-800 border border-slate-100'
                ]"
              >
                {{ msg.text }}
                <div v-if="msg.speechConfidence" class="text-[9px] mt-1 opacity-75">
                  🎤 Voice input
                </div>
              </div>
            </div>
          </div>

          <!-- Clarification Checkpoint for Patient Details -->
          <div v-if="clarifyingPatientDetails" class="border border-amber-200 rounded-xl bg-amber-50/70 p-3.5 shadow-sm space-y-2.5 mt-2">
            <div class="flex items-center gap-1.5 border-b border-amber-200 pb-1.5 text-slate-800 font-bold text-sm">
              <span class="text-amber-600">🔍</span> Verify Patient Information (Critical)
            </div>
            <div class="text-xs text-slate-700 space-y-1">
              <div><strong>First Name:</strong> {{ model.firstName }}</div>
              <div><strong>Last Name:</strong> {{ model.lastName }}</div>
              <div><strong>Sex:</strong> {{ model.sex }}</div>
              <div><strong>Birthdate:</strong> {{ model.dob }}</div>
              <div><strong>Mobile Number:</strong> {{ model.mobileNumber }}</div>
              <div><strong>Email:</strong> {{ model.email || 'Not provided' }}</div>
              <div><strong>Financially Responsible:</strong> {{ model.financiallyResponsible }}</div>
              <div v-if="model.financiallyResponsible === 'Yes'">
                <strong>Mailing Address:</strong> {{ model.mailingAddress.line1 }}, {{ model.mailingAddress.suburb }}, {{ model.mailingAddress.postCode }}
              </div>
            </div>
            <div class="text-[11px] text-amber-800 bg-white p-2 rounded border border-amber-200">
              Please say "Yes, correct" to verify, or tell me what needs changing (e.g., "Change first name to Michael").
            </div>
            <div class="flex gap-2">
              <button
                @click="confirmPatientDetails"
                class="flex-1 rounded-full bg-emerald-500 py-1.5 text-xs font-bold text-white hover:bg-emerald-600 transition"
              >
                Yes, Correct ✓
              </button>
              <button
                @click="rejectPatientDetails"
                class="flex-1 rounded-full bg-slate-200 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-300 transition"
              >
                Fix Something
              </button>
            </div>
          </div>

          <!-- Full Form Submission Preview Screen -->
          <div v-if="showingPreview" class="border border-sky-100 rounded-xl bg-white p-3.5 shadow-sm space-y-3 mt-4">
            <div class="flex items-center gap-1.5 border-b pb-2 text-slate-800 font-bold text-sm">
              <span class="text-emerald-500">📋</span> Final Review Before Submission
            </div>
            
            <div class="max-h-[240px] overflow-y-auto space-y-3 text-xs text-slate-700 pr-1">
              <!-- Patient Info -->
              <div class="bg-slate-50 p-2 rounded border border-slate-100">
                <p class="font-bold text-slate-900 border-b pb-1 mb-1">Patient & Contact Details</p>
                <div><strong>Name:</strong> {{ model.firstName }} {{ model.lastName }}</div>
                <div><strong>Sex:</strong> {{ model.sex }} | <strong>DOB:</strong> {{ model.dob }}</div>
                <div><strong>Mobile:</strong> {{ model.mobileNumber }} | <strong>Email:</strong> {{ model.email || 'N/A' }}</div>
                <div><strong>Financially Responsible:</strong> {{ model.financiallyResponsible }}</div>
                <div v-if="model.financiallyResponsible === 'Yes'">
                  <strong>Mailing Address:</strong> {{ model.mailingAddress.line1 }}, {{ model.mailingAddress.suburb }}, {{ model.mailingAddress.postCode }}
                </div>
                <div><strong>Dentist:</strong> {{ model.generalDentist || 'N/A' }}</div>
              </div>

              <!-- Insurance -->
              <div v-if="model.insurance?.company" class="bg-slate-50 p-2 rounded border border-slate-100">
                <p class="font-bold text-slate-900 border-b pb-1 mb-1">Health Insurance</p>
                <div><strong>Provider:</strong> {{ model.insurance.company }}</div>
                <div><strong>Hospital Cover:</strong> {{ model.insurance.hospitalCover }}</div>
                <div><strong>Orthodontic Cover:</strong> {{ model.insurance.orthoCover }}</div>
              </div>

              <!-- Medical Conditions -->
              <div class="bg-slate-50 p-2 rounded border border-slate-100">
                <p class="font-bold text-slate-900 border-b pb-1 mb-1">Medical Conditions</p>
                <div v-if="reportedMedicalConditions.length > 0">
                  <ul class="list-disc pl-4 space-y-1">
                    <li v-for="(cond, k) in reportedMedicalConditions" :key="k">
                      <strong>{{ cond.name }}:</strong> {{ cond.details || 'Yes' }}
                    </li>
                  </ul>
                </div>
                <div v-else class="italic text-slate-500">No medical conditions reported</div>
                <div v-if="model.allergies" class="mt-1"><strong>Allergies:</strong> {{ model.allergies }}</div>
                <div v-if="model.medications" class="mt-1"><strong>Medications:</strong> {{ model.medications }}</div>
              </div>

              <!-- Dental History -->
              <div class="bg-slate-50 p-2 rounded border border-slate-100">
                <p class="font-bold text-slate-900 border-b pb-1 mb-1">Dental History</p>
                <div v-for="(val, label) in reportedDentalSummary" :key="label">
                  <strong>{{ label }}:</strong> {{ val }}
                </div>
                <div class="mt-1"><strong>Last Dentist Visit:</strong> {{ model.dental.lastDentistVisit || 'Not provided' }}</div>
                <div v-if="model.additionalNotes" class="mt-1"><strong>Additional Notes:</strong> {{ model.additionalNotes }}</div>
              </div>
            </div>

            <div class="text-center bg-sky-50 p-2 rounded-lg text-xs text-sky-800">
              Please confirm if all details are correct.
            </div>

            <div class="flex gap-2 pt-1">
              <button
                @click="confirmAndSubmit"
                class="flex-1 rounded-full bg-emerald-500 py-2 text-xs font-bold text-white transition hover:bg-emerald-600 shadow"
              >
                Confirm & Submit ✓
              </button>
              <button
                @click="askToModify"
                class="flex-1 rounded-full bg-slate-200 py-2 text-xs font-bold text-slate-700 transition hover:bg-slate-300"
              >
                Fix Something
              </button>
            </div>
          </div>

          <!-- Listening Indicator with Visual Wave -->
          <div v-if="isListening" class="flex items-center justify-between text-xs text-red-500 bg-red-50 p-2.5 rounded-lg border border-red-100">
            <div class="flex items-center gap-2">
              <span class="relative flex h-2.5 w-2.5">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-red-500"></span>
              </span>
              <span class="font-semibold animate-pulse">Listening... Speak your answer now.</span>
            </div>
            <div class="flex items-end gap-0.5 h-3">
              <div class="w-0.5 bg-red-500 animate-[bounce_0.6s_infinite_100ms]" style="height: 40%"></div>
              <div class="w-0.5 bg-red-500 animate-[bounce_0.6s_infinite_200ms]" style="height: 90%"></div>
              <div class="w-0.5 bg-red-500 animate-[bounce_0.6s_infinite_300ms]" style="height: 60%"></div>
              <div class="w-0.5 bg-red-500 animate-[bounce_0.6s_infinite_400ms]" style="height: 100%"></div>
            </div>
          </div>
        </div>

        <!-- Input Bar Area -->
        <div class="border-t border-slate-100 bg-white p-3 space-y-2">
          <div v-if="interimTranscript" class="text-xs text-slate-500 italic px-1 truncate">
            Hearing: "{{ interimTranscript }}"
          </div>

          <div class="flex items-center gap-2">
            <!-- Mic button -->
            <button
              @click="toggleSpeechListening"
              :class="[
                'flex h-11 w-11 items-center justify-center rounded-full transition-all focus:outline-none',
                isListening
                  ? 'bg-red-500 text-white ring-4 ring-red-200 scale-105'
                  : 'bg-slate-100 hover:bg-slate-200 text-slate-600'
              ]"
              :title="isListening ? 'Click to pause listening' : 'Click to talk'"
            >
              <svg v-if="!isListening" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z" />
              </svg>
              <svg v-else class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8 7a1 1 0 00-1 1v4a1 1 0 002 0V8a1 1 0 00-1-1zm4 0a1 1 0 00-1 1v4a1 1 0 002 0V8a1 1 0 00-1-1z" clip-rule="evenodd" />
              </svg>
            </button>

            <!-- Text Input -->
            <input
              type="text"
              v-model="textInput"
              @keyup.enter="handleTextInput"
              placeholder="Type answer or click microphone..."
              class="flex-1 rounded-full border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:border-[#0E84D8] focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-100"
            />

            <!-- Send button -->
            <button
              @click="handleTextInput"
              class="flex h-11 w-11 items-center justify-center rounded-full bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] text-white hover:scale-105 transition"
              :disabled="!textInput.trim()"
            >
              <svg class="h-5 w-5 transform rotate-90" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
              </svg>
            </button>
          </div>
        </div>
      </div>
    </transition>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, nextTick, onMounted, onBeforeUnmount } from 'vue';

const props = defineProps<{
  formData: any;
}>();

const emit = defineEmits(['submit-form', 'set-step']);

const model = props.formData;

// UI States
const isOpen = ref(false);
const isListening = ref(false);
const isMuted = ref(false);
const textInput = ref('');
const interimTranscript = ref('');
const messageContainer = ref<HTMLElement | null>(null);
const clarifyingPatientDetails = ref(false);
const showingPreview = ref(false);

const messages = ref<Array<{ sender: 'bot' | 'user'; text: string; speechConfidence?: boolean }>>([]);

let recognition: any = null;
let speechTimeout: any = null;
let keepListening = false;

// Speak helper
const speak = (text: string, onFinish?: () => void) => {
  if (isMuted.value || !('speechSynthesis' in window)) {
    if (onFinish) onFinish();
    return;
  }

  stopListening();
  window.speechSynthesis.cancel();

  const utterance = new SpeechSynthesisUtterance(text);
  const voices = window.speechSynthesis.getVoices();
  const preferredVoice = voices.find(v => v.lang.startsWith('en') && (v.name.includes('Google') || v.name.includes('Natural') || v.name.includes('Samantha')));
  if (preferredVoice) utterance.voice = preferredVoice;

  utterance.onend = () => {
    setTimeout(() => {
      if (onFinish) onFinish();
    }, 350);
  };

  utterance.onerror = () => {
    setTimeout(() => {
      if (onFinish) onFinish();
    }, 350);
  };

  window.speechSynthesis.speak(utterance);
};

// Complete Question Config including ALL medical and dental fields
const questionsConfig = [
  // Step 1: Patient details
  {
    id: 'firstName',
    field: 'firstName',
    question: "What is the patient's first name, as it appears on their Birth Certificate or Driver's License?",
    parse: (val: string) => val.trim().split(' ')[0],
    step: 1
  },
  {
    id: 'lastName',
    field: 'lastName',
    question: "What is the patient's last name?",
    parse: (val: string) => val.trim(),
    step: 1
  },
  {
    id: 'sex',
    field: 'sex',
    question: "What is the patient's sex? Please say 'Male' or 'Female'.",
    parse: (val: string) => (/female/i.test(val) ? 'Female' : /male/i.test(val) ? 'Male' : ''),
    step: 1
  },
  {
    id: 'dob',
    field: 'dob',
    question: "What is the patient's birthdate? (E.g. October 12, 2010)",
    parse: (val: string) => parseDate(val),
    step: 1
  },
  {
    id: 'financiallyResponsible',
    field: 'financiallyResponsible',
    question: "Is the patient financially responsible for this account? Say 'Yes' or 'No'.",
    parse: (val: string) => (/yes|yeah|sure|correct/i.test(val) ? 'Yes' : 'No'),
    step: 1
  },
  {
    id: 'mobileNumber',
    field: 'mobileNumber',
    question: "What is the patient's mobile number?",
    parse: (val: string) => val.replace(/\D/g, ''),
    step: 1
  },
  {
    id: 'email',
    field: 'email',
    question: "What is the patient's email address?",
    parse: (val: string) => val.toLowerCase().replace(/\s/g, ''),
    step: 1
  },
  {
    id: 'mailingAddressLine1',
    field: 'mailingAddress.line1',
    question: "What is your primary mailing address line 1? (e.g. 24 Ocean Drive)",
    condition: () => model.financiallyResponsible === 'Yes',
    parse: (val: string) => val.trim(),
    step: 1
  },
  {
    id: 'mailingAddressSuburb',
    field: 'mailingAddress.suburb',
    question: "What suburb?",
    condition: () => model.financiallyResponsible === 'Yes',
    parse: (val: string) => val.trim(),
    step: 1
  },
  {
    id: 'mailingAddressPostCode',
    field: 'mailingAddress.postCode',
    question: "What is the post code?",
    condition: () => model.financiallyResponsible === 'Yes',
    parse: (val: string) => val.replace(/\D/g, ''),
    step: 1
  },
  {
    id: 'familialStatus',
    field: 'familialStatus',
    question: "What is your familial status? Say 'Two parents', 'Single parent sole custody', or 'Single parent partial custody'.",
    condition: () => model.financiallyResponsible === 'No',
    parse: (val: string) => {
      if (/two|2|both/i.test(val)) return 'Single/Never married'; // matches first option
      if (/sole/i.test(val)) return 'Living with partner'; // matches second option
      return 'Married'; // matches third option
    },
    step: 1
  },
  {
    id: 'primaryPartyFirstName',
    field: 'primaryParty.firstName',
    question: "What is the Primary Responsible Party's first name?",
    condition: () => model.financiallyResponsible === 'No',
    parse: (val: string) => val.trim(),
    step: 1
  },
  {
    id: 'primaryPartyLastName',
    field: 'primaryParty.lastName',
    question: "What is the Primary Responsible Party's last name?",
    condition: () => model.financiallyResponsible === 'No',
    parse: (val: string) => val.trim(),
    step: 1
  },
  {
    id: 'primaryPartyMobile',
    field: 'primaryParty.mobile',
    question: "What is the Primary Responsible Party's mobile phone number?",
    condition: () => model.financiallyResponsible === 'No',
    parse: (val: string) => val.replace(/\D/g, ''),
    step: 1
  },
  {
    id: 'primaryPartyEmail',
    field: 'primaryParty.email',
    question: "What is the Primary Responsible Party's email?",
    condition: () => model.financiallyResponsible === 'No',
    parse: (val: string) => val.toLowerCase().replace(/\s/g, ''),
    step: 1
  },
  {
    id: 'generalDentist',
    field: 'generalDentist',
    question: "Who do you currently see for your General Dentist check-ups?",
    parse: (val: string) => val.trim(),
    step: 1
  },
  {
    id: 'insuranceCompany',
    field: 'insurance.company',
    question: "Which Private Health Insurance company are you with? (e.g. BUPA, NIB, HCF, Medibank, CBHS, or say 'None')",
    parse: (val: string) => {
      const v = val.toLowerCase();
      if (/none|no/i.test(v)) return '';
      if (/bupa/i.test(v)) return 'BUPA';
      if (/nib/i.test(v)) return 'NIB';
      if (/hcf/i.test(v)) return 'HCF';
      if (/medibank/i.test(v)) return 'Medibank';
      if (/cbhs/i.test(v)) return 'CBHS';
      return 'Other';
    },
    step: 1
  },
  {
    id: 'hospitalCover',
    field: 'insurance.hospitalCover',
    question: "Do you have Hospital Cover? Say 'Yes', 'No', or 'I don't know'.",
    condition: () => !!model.insurance.company,
    parse: (val: string) => (/yes|yeah/i.test(val) ? 'Yes' : /no/i.test(val) ? 'No' : "I don't know"),
    step: 1
  },
  {
    id: 'orthoCover',
    field: 'insurance.orthoCover',
    question: "Do you have Orthodontic Cover? Say 'Yes active', 'Yes with waiting period', or 'No'.",
    condition: () => !!model.insurance.company,
    parse: (val: string) => {
      if (/active/i.test(val)) return 'Yes, and it is ACTIVE';
      if (/waiting|period|not sure/i.test(val)) return 'Yes, but it has a waiting period';
      return "No / I don't know / I don't have cover";
    },
    step: 1
  },

  // Checkpoint: Clarify Patient Details to prevent errors
  {
    id: 'patientVerificationCheckpoint',
    field: 'patientVerificationCheckpoint',
    question: "",
    isCheckpoint: true,
    step: 1
  },

  // Step 2: Full Medical History (All 22 fields mapped comprehensively)
  {
    id: 'heartProblems',
    field: 'medicalHistory.heartProblems',
    question: "Do you have any history of heart problems or heart surgery? (Yes or No)",
    parseMedical: 'heartProblems',
    step: 2
  },
  {
    id: 'bloodPressure',
    field: 'medicalHistory.bloodPressure',
    question: "Any blood pressure issues? Say 'High blood pressure', 'Low blood pressure', or 'No'.",
    parseMedical: 'bloodPressure',
    step: 2
  },
  {
    id: 'excessiveBruising',
    field: 'medicalHistory.excessiveBruising',
    question: "Any history of excessive bruising or bleeding? (Yes or No)",
    parseMedical: 'excessiveBruising',
    step: 2
  },
  {
    id: 'anaemia',
    field: 'medicalHistory.anaemia',
    question: "History of Anaemia? (Yes or No)",
    parseMedical: 'anaemia',
    step: 2
  },
  {
    id: 'hepatitis',
    field: 'medicalHistory.hepatitis',
    question: "Any Hepatitis, Jaundice, or Liver disease? (Yes or No)",
    parseMedical: 'hepatitis',
    step: 2
  },
  {
    id: 'kidneyDisease',
    field: 'medicalHistory.kidneyDisease',
    question: "Any history of Kidney disease? (Yes or No)",
    parseMedical: 'kidneyDisease',
    step: 2
  },
  {
    id: 'diabetes',
    field: 'medicalHistory.diabetes',
    question: "Any history of Diabetes? Say 'Yes insulin dependent', 'Yes non-insulin', or 'No'.",
    parseMedical: 'diabetes',
    step: 2
  },
  {
    id: 'boneDisorders',
    field: 'medicalHistory.boneDisorders',
    question: "Any bone disorders, including Osteoporosis? (Yes or No)",
    parseMedical: 'boneDisorders',
    step: 2
  },
  {
    id: 'jointSwelling',
    field: 'medicalHistory.jointSwelling',
    question: "Any joint swelling or pain, including Arthritis? (Yes or No)",
    parseMedical: 'jointSwelling',
    step: 2
  },
  {
    id: 'epilepsy',
    field: 'medicalHistory.epilepsy',
    question: "Any history of Epilepsy, seizures, fainting, or dizziness? (Yes or No)",
    parseMedical: 'epilepsy',
    step: 2
  },
  {
    id: 'thyroid',
    field: 'medicalHistory.thyroid',
    question: "Any Thyroid problems or goitre? (Over-active, under-active, or No)",
    parseMedical: 'thyroid',
    step: 2
  },
  {
    id: 'tuberculosis',
    field: 'medicalHistory.tuberculosis',
    question: "Any Tuberculosis, Asthma, Bronchitis, or lung conditions? (Yes or No)",
    parseMedical: 'tuberculosis',
    step: 2
  },
  {
    id: 'anxiety',
    field: 'medicalHistory.anxiety',
    question: "Any history of Anxiety or Depression? (Yes or No)",
    parseMedical: 'anxiety',
    step: 2
  },
  {
    id: 'cancer',
    field: 'medicalHistory.cancer',
    question: "Any history of Cancer or malignancy of any kind? (Yes or No)",
    parseMedical: 'cancer',
    step: 2
  },
  {
    id: 'chemotherapy',
    field: 'medicalHistory.chemotherapy',
    question: "Have you had Chemotherapy or Radiation therapy? (Yes or No)",
    parseMedical: 'chemotherapy',
    step: 2
  },
  {
    id: 'transplantedOrgan',
    field: 'medicalHistory.transplantedOrgan',
    question: "Have you had a transplanted organ, bone marrow, or stem cells? (Yes or No)",
    parseMedical: 'transplantedOrgan',
    step: 2
  },
  {
    id: 'sleepApnoea',
    field: 'medicalHistory.sleepApnoea',
    question: "Any sleep apnoea, snoring, or breathing issues? (Yes or No)",
    parseMedical: 'sleepApnoea',
    step: 2
  },
  {
    id: 'speechProblems',
    field: 'medicalHistory.speechProblems',
    question: "Any speech problems or history of speech therapy? (Yes or No)",
    parseMedical: 'speechProblems',
    step: 2
  },
  {
    id: 'tonsilsRemoved',
    field: 'medicalHistory.tonsilsRemoved',
    question: "Have you had your tonsils removed? (Yes or No)",
    parseMedical: 'tonsilsRemoved',
    step: 2
  },
  {
    id: 'adenoidsRemoved',
    field: 'medicalHistory.adenoidsRemoved',
    question: "Have you had your adenoids removed? (Yes or No)",
    parseMedical: 'adenoidsRemoved',
    step: 2
  },
  {
    id: 'nasalObstruction',
    field: 'medicalHistory.nasalObstruction',
    question: "Do you experience nasal obstruction? (Yes or No)",
    parseMedical: 'nasalObstruction',
    step: 2
  },
  {
    id: 'earaches',
    field: 'medicalHistory.earaches',
    question: "Do you get frequent earaches? (Yes or No)",
    parseMedical: 'earaches',
    step: 2
  },
  {
    id: 'allergies',
    field: 'allergies',
    question: "Do you have any allergies? (Please list them, or say 'None')",
    parse: (val: string) => (/none|no/i.test(val) ? '' : val.trim()),
    step: 2
  },
  {
    id: 'medications',
    field: 'medications',
    question: "Are you currently taking any drugs or medications? (Please list, or say 'None')",
    parse: (val: string) => (/none|no/i.test(val) ? '' : val.trim()),
    step: 2
  },

  // Step 3: Complete Dental History (All 12 items covered)
  {
    id: 'significantInjuries',
    field: 'dental.significantInjuries',
    question: "Have you had significant injuries to your face, mouth, or teeth? (Yes or No)",
    parseDental: 'significantInjuries',
    step: 3
  },
  {
    id: 'thumbSucking',
    field: 'dental.thumbSucking',
    question: "Any thumb-sucking, finger, or tongue habits? (Yes or No)",
    parseDental: 'thumbSucking',
    step: 3
  },
  {
    id: 'grindTeeth',
    field: 'dental.grindTeeth',
    question: "Do you grind your teeth, clench, or have a sore jaw? (Yes or No)",
    parseDental: 'grindTeeth',
    step: 3
  },
  {
    id: 'frequentBlisters',
    field: 'dental.frequentBlisters',
    question: "Do you get frequent blisters or canker sores? (Yes or No)",
    parseDental: 'frequentBlisters',
    step: 3
  },
  {
    id: 'extensiveDecay',
    field: 'dental.extensiveDecay',
    question: "Do you have extensive tooth decay? (Yes or No)",
    parseDental: 'extensiveDecay',
    step: 3
  },
  {
    id: 'previousExtractions',
    field: 'dental.previousExtractions',
    question: "Have you had previous dental extractions? (Yes or No)",
    parseDental: 'previousExtractions',
    step: 3
  },
  {
    id: 'difficultySwallowing',
    field: 'dental.difficultySwallowing',
    question: "Do you have difficulty swallowing or chewing? (Yes or No)",
    parseDental: 'difficultySwallowing',
    step: 3
  },
  {
    id: 'painClicking',
    field: 'dental.painClicking',
    question: "Do you have pain or clicking in your jaw? (Yes or No)",
    parseDental: 'painClicking',
    step: 3
  },
  {
    id: 'wisdomTeeth',
    field: 'dental.wisdomTeeth',
    question: "Are any inside wisdom teeth hot, cold, or highly loose or sensitive? (Yes or No)",
    parseDental: 'wisdomTeeth',
    step: 3
  },
  {
    id: 'seeDentist',
    field: 'dental.seeDentist',
    question: "Do you see a General Dentist regularly, at least once a year? (Yes or No)",
    parseDental: 'seeDentist',
    step: 3
  },
  {
    id: 'lastDentistVisit',
    field: 'dental.lastDentistVisit',
    question: "Approximately when was your last dentist visit? (E.g. last month, or October 2024)",
    parse: (val: string) => parseDate(val) || val,
    step: 3
  },
  {
    id: 'xrays6Months',
    field: 'dental.xrays6Months',
    question: "Have you had dental X-rays taken in the last 6 months? (Yes or No)",
    parseDental: 'xrays6Months',
    step: 3
  },
  {
    id: 'seenOrthodontist',
    field: 'dental.seenOrthodontist',
    question: "Have you ever seen an Orthodontist before? (Yes or No)",
    parseDental: 'seenOrthodontist',
    step: 3
  },

  // Step 4: Notes
  {
    id: 'additionalNotes',
    field: 'additionalNotes',
    question: "Do you have any questions, notes, or credit to give a referrer? (Or say 'None')",
    parse: (val: string) => (/no|none|nothing/i.test(val) ? '' : val.trim()),
    step: 4
  }
];

const currentQuestionIndex = ref(0);

const activeQuestions = computed(() => {
  return questionsConfig.filter(q => !q.condition || q.condition());
});

const totalQuestions = computed(() => activeQuestions.value.length);

const currentQuestion = computed(() => {
  return activeQuestions.value[currentQuestionIndex.value];
});

const completionPercentage = computed(() => {
  if (showingPreview.value) return 100;
  return Math.round((currentQuestionIndex.value / totalQuestions.value) * 100);
});

// Summary getters
const reportedMedicalConditions = computed(() => {
  const result: Array<{ name: string; details: string }> = [];
  const med = model.medicalHistory;
  if (!med) return result;
  
  const labels: Record<string, string> = {
    heartProblems: 'Heart Problems',
    bloodPressure: 'Blood Pressure',
    excessiveBruising: 'Excessive Bruising/Bleeding',
    anaemia: 'Anaemia',
    hepatitis: 'Hepatitis/Liver Disease',
    kidneyDisease: 'Kidney Disease',
    diabetes: 'Diabetes',
    boneDisorders: 'Bone Disorders',
    jointSwelling: 'Joint Swelling/Arthritis',
    epilepsy: 'Epilepsy/Seizures',
    thyroid: 'Thyroid Problems',
    tuberculosis: 'Lung Conditions/Asthma',
    anxiety: 'Anxiety/Depression',
    cancer: 'Cancer',
    chemotherapy: 'Chemo/Radiation',
    transplantedOrgan: 'Transplant',
    sleepApnoea: 'Sleep Apnoea/Snoring',
    speechProblems: 'Speech Problems',
    tonsilsRemoved: 'Tonsils Removed',
    adenoidsRemoved: 'Adenoids Removed',
    nasalObstruction: 'Nasal Obstruction',
    earaches: 'Earaches'
  };

  Object.keys(labels).forEach(key => {
    if (med[key]?.checked) {
      result.push({
        name: labels[key],
        details: med[key].details || med[key].type || 'Yes'
      });
    }
  });
  return result;
});

const reportedDentalSummary = computed(() => {
  const summary: Record<string, string> = {};
  const d = model.dental;
  if (!d) return summary;

  const labels: Record<string, string> = {
    significantInjuries: 'Injuries to face/mouth',
    thumbSucking: 'Thumb/tongue habit',
    grindTeeth: 'Grind/clench teeth',
    frequentBlisters: 'Canker sores/blisters',
    extensiveDecay: 'Extensive decay',
    previousExtractions: 'Dental extractions',
    difficultySwallowing: 'Difficulty swallowing',
    painClicking: 'Jaw clicking/pain',
    wisdomTeeth: 'Sensitive wisdom teeth',
    seeDentist: 'Regular check-ups',
    xrays6Months: 'X-rays in last 6 months',
    seenOrthodontist: 'Seen Orthodontist before'
  };

  Object.keys(labels).forEach(key => {
    if (d[key] === 'Yes') {
      summary[labels[key]] = d[`${key}Details`] ? `Yes (${d[`${key}Details`]})` : 'Yes';
    } else {
      summary[labels[key]] = 'No';
    }
  });
  return summary;
});

function parseDate(val: string): string {
  const date = new Date(val);
  if (!isNaN(date.getTime())) {
    return date.toISOString().split('T')[0];
  }
  const parts = val.match(/(\d{1,2})[\s/-]+(\d{1,2})[\s/-]+(\d{4})/);
  if (parts) {
    const d = parts[1].padStart(2, '0');
    const m = parts[2].padStart(2, '0');
    const y = parts[3];
    return `${y}-${m}-${d}`;
  }
  return '';
}

// Conversation triggers
const toggleChat = () => {
  isOpen.value = !isOpen.value;
  if (isOpen.value) {
    nextTick(() => {
      scrollToBottom();
      askCurrentQuestion();
    });
  } else {
    stopListening();
  }
};

const askCurrentQuestion = () => {
  if (showingPreview.value) return;

  if (currentQuestionIndex.value >= activeQuestions.value.length) {
    showPreviewScreen();
    return;
  }

  const q = currentQuestion.value;
  if (q.step) {
    emit('set-step', q.step);
  }

  if (q.isCheckpoint) {
    clarifyingPatientDetails.value = true;
    const checkMsg = "Please verify the patient details shown below. Is all of this information correct?";
    messages.value.push({ sender: 'bot', text: checkMsg });
    scrollToBottom();
    speak(checkMsg, () => {
      if (isOpen.value && !isMuted.value) {
        startListening();
      }
    });
    return;
  }

  const botMessage = q.question;
  messages.value.push({ sender: 'bot', text: botMessage });
  scrollToBottom();

  speak(botMessage, () => {
    if (isOpen.value && !isMuted.value) {
      startListening();
    }
  });
};

const confirmPatientDetails = () => {
  clarifyingPatientDetails.value = false;
  messages.value.push({ sender: 'user', text: "Yes, that's correct." });
  const ackMsg = "Excellent! Let's move onto medical history.";
  messages.value.push({ sender: 'bot', text: ackMsg });
  scrollToBottom();

  currentQuestionIndex.value++;
  speak(ackMsg, () => {
    askCurrentQuestion();
  });
};

const rejectPatientDetails = () => {
  clarifyingPatientDetails.value = false;
  const fixMsg = "No problem. Let's restart the details so we get everything 100% accurate. What is the patient's first name?";
  messages.value.push({ sender: 'bot', text: fixMsg });
  currentQuestionIndex.value = 0;
  scrollToBottom();
  speak(fixMsg, () => {
    if (isOpen.value && !isMuted.value) {
      startListening();
    }
  });
};

const handleResponse = (text: string, isVoice = false) => {
  if (!text.trim()) return;

  if (clarifyingPatientDetails.value) {
    if (/yes|correct|yeah|true|right/i.test(text)) {
      confirmPatientDetails();
    } else {
      rejectPatientDetails();
    }
    return;
  }

  messages.value.push({ sender: 'user', text, speechConfidence: isVoice });
  scrollToBottom();

  const q = currentQuestion.value;
  if (!q) return;

  if (q.parseMedical) {
    const key = q.parseMedical;
    const isYes = /yes|yeah|had|have|true/i.test(text);
    model.medicalHistory[key].checked = isYes;
    if (isYes) {
      const details = text.replace(/yes|yeah|had|have/i, '').trim();
      if (key === 'diabetes') {
        model.medicalHistory.diabetes.type = /insulin/i.test(text) ? 'Insulin dependent' : 'Non-insulin dependent';
        model.medicalHistory.diabetes.status = 'Well controlled';
      } else if (key === 'bloodPressure') {
        model.medicalHistory.bloodPressure.type = /high/i.test(text) ? 'High blood pressure under control with medications' : 'Low blood pressure under control with medications';
      } else if (key === 'speechProblems') {
        model.medicalHistory.speechProblems.therapyHistory = /therapy|successful/i.test(text) ? 'Yes and it has been successful' : 'Currently attending';
      } else {
        model.medicalHistory[key].details = details || 'Yes';
      }
    }
  } else if (q.parseDental) {
    const key = q.parseDental;
    const isYes = /yes|yeah|had|have|true/i.test(text);
    model.dental[key] = isYes ? 'Yes' : 'No';
    if (isYes && model.dental[`${key}Details`] !== undefined) {
      model.dental[`${key}Details`] = text.replace(/yes|yeah/i, '').trim() || 'Yes';
    }
  } else if (q.field.includes('.')) {
    const [obj, sub] = q.field.split('.');
    model[obj][sub] = q.parse ? q.parse(text) : text;
  } else {
    model[q.field] = q.parse ? q.parse(text) : text;
  }

  currentQuestionIndex.value++;
  setTimeout(() => {
    askCurrentQuestion();
  }, 600);
};

const showPreviewScreen = () => {
  showingPreview.value = true;
  emit('set-step', 5);
  const finishMessage = "All medical, dental, and patient details are captured! Please review the complete summary below. Does everything look accurate?";
  messages.value.push({ sender: 'bot', text: finishMessage });
  speak(finishMessage);
  scrollToBottom();
};

const confirmAndSubmit = () => {
  messages.value.push({ sender: 'bot', text: "Form submitted successfully! Thank you." });
  speak("Submitting application now.");
  setTimeout(() => {
    emit('submit-form');
    isOpen.value = false;
  }, 1000);
};

const askToModify = () => {
  showingPreview.value = false;
  messages.value.push({ sender: 'bot', text: "Let's review from the start to make sure everything is correct." });
  speak("Let's review from the start.");
  currentQuestionIndex.value = 0;
  scrollToBottom();
};

const handleTextInput = () => {
  if (!textInput.value.trim()) return;
  const val = textInput.value;
  textInput.value = '';
  stopListening();
  handleResponse(val, false);
};

// Web Speech API Initialization
const initSpeechRecognition = () => {
  const SpeechRecognition = (window as any).SpeechRecognition || (window as any).webkitSpeechRecognition;
  if (!SpeechRecognition) return;

  recognition = new SpeechRecognition();
  recognition.continuous = true;
  recognition.interimResults = true;
  recognition.lang = 'en-US';

  recognition.onstart = () => {
    isListening.value = true;
    interimTranscript.value = '';
  };

  recognition.onresult = (event: any) => {
    let interim = '';
    for (let i = event.resultIndex; i < event.results.length; ++i) {
      if (event.results[i].isFinal) {
        const resultText = event.results[i][0].transcript;
        interimTranscript.value = '';
        stopListening();
        handleResponse(resultText, true);
        return;
      } else {
        interim += event.results[i][0].transcript;
      }
    }
    interimTranscript.value = interim;

    if (speechTimeout) clearTimeout(speechTimeout);
    speechTimeout = setTimeout(() => {
      if (interimTranscript.value.trim()) {
        const finalGuess = interimTranscript.value;
        interimTranscript.value = '';
        stopListening();
        handleResponse(finalGuess, true);
      }
    }, 2200);
  };

  recognition.onerror = (e: any) => {
    console.warn('Speech recognition error:', e.error);
    if (e.error === 'no-speech' && keepListening) return;
    isListening.value = false;
  };

  recognition.onend = () => {
    if (keepListening && isOpen.value && !showingPreview.value) {
      setTimeout(() => {
        if (keepListening) {
          try {
            recognition.start();
          } catch (err) {
            console.error('Restart failed:', err);
          }
        }
      }, 300);
    } else {
      isListening.value = false;
    }
  };
};

const startListening = () => {
  if (!recognition) initSpeechRecognition();
  if (recognition) {
    keepListening = true;
    if (!isListening.value) {
      try {
        recognition.start();
      } catch (e) {
        console.warn('Recognition already active:', e);
      }
    }
  }
};

const stopListening = () => {
  keepListening = false;
  if (speechTimeout) clearTimeout(speechTimeout);
  if (recognition && isListening.value) {
    recognition.stop();
  }
  isListening.value = false;
};

const toggleSpeechListening = () => {
  if (isListening.value) {
    stopListening();
  } else {
    startListening();
  }
};

const toggleMute = () => {
  isMuted.value = !isMuted.value;
  if (isMuted.value) {
    window.speechSynthesis.cancel();
    stopListening();
  }
};

const resetConversation = () => {
  currentQuestionIndex.value = 0;
  showingPreview.value = false;
  clarifyingPatientDetails.value = false;
  messages.value = [];
  interimTranscript.value = '';
  askCurrentQuestion();
};

const scrollToBottom = () => {
  nextTick(() => {
    if (messageContainer.value) {
      messageContainer.value.scrollTop = messageContainer.value.scrollHeight;
    }
  });
};

onMounted(() => {
  initSpeechRecognition();
});

onBeforeUnmount(() => {
  stopListening();
  if (window.speechSynthesis) window.speechSynthesis.cancel();
});
</script>

<style scoped>
.chat-slide-enter-active,
.chat-slide-leave-active {
  transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1);
}
.chat-slide-enter-from,
.chat-slide-leave-to {
  opacity: 0;
  transform: translateY(20px) scale(0.95);
}
</style>