<template>
    <Head title="Online Form" />
    <div class="min-h-screen px-10 py-10 sm:px-6 md:px-32 lg:px-64 xl:px-80">
        <transition name="fade-slide" mode="out-in">
            <div
                v-if="isSuccess"
                class="shadow-soft border-primary rounded-2xl border-t-8 bg-white p-10 text-center"
            >
                <div
                    class="bg-primaryLight text-primary mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-full"
                >
                    <svg
                        class="h-10 w-10"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M5 13l4 4L19 7"
                        ></path>
                    </svg>
                </div>
                <h2 class="mb-3 text-3xl font-bold text-slate-800">
                    Submission Complete!
                </h2>
                <p class="text-lg text-slate-600">
                    Thank you, {{ formData.firstName }}. Your secure details
                    have been received.
                </p>
                <div class="flex mt-5 justify-center items-center">
                    <button
                        @click="resetForm"
                        class="mr-2 rounded-full bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] px-4 py-2 font-bold text-white transition-all hover:scale-105 hover:shadow-md"
                    >
                        Submit Another Request
                    </button>
                    <Link href="/" class="mr-2 rounded-full bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] px-4 py-2 font-bold text-white transition-all hover:scale-105 hover:shadow-md">
                        <a

                        >
                            Go to BrightSmile Homepage
                            <i
                                class="fa-solid fa-arrow-right text-sm"
                            ></i>
                        </a>
                    </Link>
                </div>
            </div>

            <div
                v-else
                class="shadow-soft border-primary overflow-hidden rounded-2xl border-x border-t-8 border-x-gray-300 bg-white"
            >
                <div
                    class="flex flex-col justify-between gap-4 border-b border-slate-100 px-8 pb-6 pt-10 md:flex-row md:items-center"
                >
                    <div>
                        <h1
                            class="text-3xl font-bold uppercase tracking-tight text-slate-800"
                        >
                            Bright Smiles Orthodontics
                        </h1>
                        <p class="mt-1 text-slate-500">Patient Online Form</p>
                    </div>
                </div>

                <div
                    class="flex flex-wrap gap-4 border-b border-slate-200 bg-slate-50 px-8 py-4 text-sm font-medium text-slate-500"
                >
                    <div
                        v-for="(stepName, index) in stepNames"
                        :key="index"
                        class="flex items-center gap-2"
                        :class="{
                            'text-primary font-bold': currentStep === index + 1,
                            'opacity-50': currentStep < index + 1,
                        }"
                    >
                        <span
                            class="flex h-5 w-5 items-center justify-center rounded-full border text-xs"
                            :class="
                                currentStep >= index + 1
                                    ? 'border-primary bg-primary text-white'
                                    : 'border-slate-300'
                            "
                        >
                            {{ currentStep > index + 1 ? '✓' : index + 1 }}
                        </span>
                        {{ stepName }}
                        <span v-if="index < stepNames.length - 1" class="ml-2"
                            >→</span
                        >
                    </div>
                </div>

                <div class="h-1.5 w-full bg-slate-200">
                    <div
                        class="bg-primary h-1.5 transition-all duration-300"
                        :style="{ width: `${(currentStep / 5) * 100}%` }"
                    ></div>
                </div>

                <form @submit.prevent="submitForm" class="p-8">
                    <transition name="fade-slide" mode="out-in">
                        <div v-if="currentStep === 1" key="step1">
                            <div class="mb-10 space-y-8">
                                <div>
                                    <h3
                                        class="mb-6 border-b pb-2 text-xl font-bold text-slate-800"
                                    >
                                        Patient's Details
                                    </h3>

                                    <div
                                        class="mb-5 grid grid-cols-1 gap-5 md:grid-cols-2"
                                    >
                                        <div>
                                            <label
                                                class="mb-1 block text-sm font-semibold text-slate-700"
                                                >Patient Status (Office use
                                                only)</label
                                            >
                                            <input
                                                type="text"
                                                v-model="formData.patientStatus"
                                                class="v-input"
                                                maxlength="255"
                                            />
                                        </div>
                                    </div>

                                    <div
                                        class="mb-5 grid grid-cols-1 gap-5 md:grid-cols-2"
                                    >
                                        <div>
                                            <label
                                                class="mb-1 block text-sm font-semibold text-slate-700"
                                                >First Name (as it appears on
                                                Birth Certificate/Driver's
                                                License)
                                                <span class="text-red-500"
                                                    >*</span
                                                ></label
                                            >
                                            <input
                                                id="field-firstName"
                                                type="text"
                                                v-model="formData.firstName"
                                                class="v-input"
                                                :class="{
                                                    'border-red-500 focus:border-red-500 focus:ring-red-500':
                                                        errors.firstName,
                                                }"
                                                maxlength="255"
                                            />
                                            <span
                                                v-if="errors.firstName"
                                                class="mt-1 block text-xs text-red-500"
                                                >{{ errors.firstName }}</span
                                            >
                                        </div>
                                        <div>
                                            <label
                                                class="mb-1 block text-sm font-semibold text-slate-700"
                                                >Last Name (as it appears on
                                                Birth Certificate/Driver's
                                                License)
                                                <span class="text-red-500"
                                                    >*</span
                                                ></label
                                            >
                                            <input
                                                id="field-lastName"
                                                type="text"
                                                v-model="formData.lastName"
                                                class="v-input"
                                                :class="{
                                                    'border-red-500 focus:border-red-500 focus:ring-red-500':
                                                        errors.lastName,
                                                }"
                                                maxlength="255"
                                            />
                                            <span
                                                v-if="errors.lastName"
                                                class="mt-1 block text-xs text-red-500"
                                                >{{ errors.lastName }}</span
                                            >
                                        </div>
                                    </div>

                                    <div
                                        class="mb-5 grid grid-cols-1 gap-5 md:grid-cols-3"
                                    >
                                        <div>
                                            <label
                                                class="mb-2 block text-sm font-semibold text-slate-700"
                                                >Sex
                                                <span class="text-red-500"
                                                    >*</span
                                                ></label
                                            >
                                            <div class="flex gap-4">
                                                <label
                                                    class="flex cursor-pointer items-center gap-2"
                                                >
                                                    <input
                                                        id="field-sex"
                                                        type="radio"
                                                        v-model="formData.sex"
                                                        value="Male"
                                                        class="custom-check"
                                                    />
                                                    Male
                                                </label>
                                                <label
                                                    class="flex cursor-pointer items-center gap-2"
                                                >
                                                    <input
                                                        type="radio"
                                                        v-model="formData.sex"
                                                        value="Female"
                                                        class="custom-check"
                                                    />
                                                    Female
                                                </label>
                                            </div>
                                            <span
                                                v-if="errors.sex"
                                                class="mt-1 block text-xs text-red-500"
                                                >{{ errors.sex }}</span
                                            >
                                        </div>
                                        <div>
                                            <label
                                                class="mb-1 block text-sm font-semibold text-slate-700"
                                                >Birthdate
                                                <span class="text-red-500"
                                                    >*</span
                                                ></label
                                            >
                                            <input
                                                id="field-dob"
                                                type="date"
                                                v-model="formData.dob"
                                                class="v-input"
                                                :class="{
                                                    'border-red-500 focus:border-red-500 focus:ring-red-500':
                                                        errors.dob,
                                                }"
                                            />
                                            <span
                                                v-if="errors.dob"
                                                class="mt-1 block text-xs text-red-500"
                                                >{{ errors.dob }}</span
                                            >
                                        </div>
                                        <div>
                                            <label
                                                class="mb-2 block text-sm font-semibold text-slate-700"
                                                >Patient is Financially
                                                Responsible for the
                                                Account</label
                                            >
                                            <div class="mb-1 flex gap-4">
                                                <label
                                                    class="flex cursor-pointer items-center gap-2"
                                                >
                                                    <input
                                                        type="radio"
                                                        v-model="
                                                            formData.financiallyResponsible
                                                        "
                                                        value="Yes"
                                                        class="custom-check"
                                                    />
                                                    Yes
                                                </label>
                                                <label
                                                    class="flex cursor-pointer items-center gap-2"
                                                >
                                                    <input
                                                        type="radio"
                                                        v-model="
                                                            formData.financiallyResponsible
                                                        "
                                                        value="No"
                                                        class="custom-check"
                                                    />
                                                    No
                                                </label>
                                            </div>
                                            <p
                                                class="text-xs italic text-slate-500"
                                            >
                                                Note: if the patient is a MINOR,
                                                the financially Responsible
                                                Party/parent Guardian is entered
                                                below.
                                            </p>
                                        </div>
                                    </div>

                                    <div
                                        class="mb-5 grid grid-cols-1 gap-5 md:grid-cols-2"
                                    >
                                        <div>
                                            <label
                                                class="mb-1 block text-sm font-semibold text-slate-700"
                                            >
                                                Patient's Mobile Number (If
                                                applicable)
                                                <span class="text-red-500"
                                                    >*</span
                                                >
                                            </label>
                                            <input
                                                id="field-mobileNumber"
                                                type="text"
                                                v-model="formData.mobileNumber"
                                                class="v-input"
                                                :class="{
                                                    'border-red-500 focus:border-red-500 focus:ring-red-500':
                                                        errors.mobileNumber,
                                                }"
                                                placeholder="0400 000 000"
                                                maxlength="20"
                                            />
                                            <span
                                                v-if="errors.mobileNumber"
                                                class="mt-1 block text-xs text-red-500"
                                                >{{ errors.mobileNumber }}</span
                                            >
                                        </div>
                                        <div>
                                            <label
                                                class="mb-1 block text-sm font-semibold text-slate-700"
                                            >
                                                Patient's Email (If applicable)
                                            </label>
                                            <input
                                                id="field-email"
                                                type="email"
                                                v-model="formData.email"
                                                class="v-input"
                                                :class="{
                                                    'border-red-500 focus:border-red-500 focus:ring-red-500':
                                                        errors.email,
                                                }"
                                                placeholder="patient@email.com"
                                                maxlength="255"
                                            />
                                            <span
                                                v-if="errors.email"
                                                class="mt-1 block text-xs text-red-500"
                                                >{{ errors.email }}</span
                                            >
                                        </div>
                                    </div>

                                    <Transition name="fade-slide">
                                        <div
                                            v-if="
                                                formData.financiallyResponsible ===
                                                'Yes'
                                            "
                                            class="mb-5 rounded-lg border border-slate-200 bg-slate-50 p-4"
                                        >
                                            <label
                                                class="mb-2 block text-sm font-semibold text-slate-700"
                                                >Primary Mailing Address
                                                <span class="text-red-500"
                                                    >*</span
                                                >
                                            </label>
                                            <input
                                                id="field-mailingAddress_line1"
                                                type="text"
                                                v-model="
                                                    formData.mailingAddress
                                                        .line1
                                                "
                                                class="v-input mb-3"
                                                :class="{
                                                    'border-red-500 focus:border-red-500 focus:ring-red-500':
                                                        errors[
                                                            'mailingAddress.line1'
                                                        ],
                                                }"
                                                placeholder="Address Line 1"
                                                maxlength="255"
                                            />
                                            <span
                                                v-if="
                                                    errors[
                                                        'mailingAddress.line1'
                                                    ]
                                                "
                                                class="-mt-2 mb-3 block text-xs text-red-500"
                                                >{{
                                                    errors[
                                                        'mailingAddress.line1'
                                                    ]
                                                }}</span
                                            >
                                            <input
                                                type="text"
                                                v-model="
                                                    formData.mailingAddress
                                                        .line2
                                                "
                                                class="v-input mb-3"
                                                placeholder="Address Line 2"
                                                maxlength="255"
                                            />
                                            <div class="grid grid-cols-2 gap-4">
                                                <div>
                                                    <input
                                                        id="field-mailingAddress_suburb"
                                                        type="text"
                                                        v-model="
                                                            formData
                                                                .mailingAddress
                                                                .suburb
                                                        "
                                                        class="v-input"
                                                        :class="{
                                                            'border-red-500 focus:border-red-500 focus:ring-red-500':
                                                                errors[
                                                                    'mailingAddress.suburb'
                                                                ],
                                                        }"
                                                        placeholder="Suburb"
                                                        maxlength="255"
                                                    />
                                                    <span
                                                        v-if="
                                                            errors[
                                                                'mailingAddress.suburb'
                                                            ]
                                                        "
                                                        class="mt-1 block text-xs text-red-500"
                                                        >{{
                                                            errors[
                                                                'mailingAddress.suburb'
                                                            ]
                                                        }}</span
                                                    >
                                                </div>
                                                <div>
                                                    <input
                                                        id="field-mailingAddress_postCode"
                                                        type="text"
                                                        v-model="
                                                            formData
                                                                .mailingAddress
                                                                .postCode
                                                        "
                                                        class="v-input"
                                                        :class="{
                                                            'border-red-500 focus:border-red-500 focus:ring-red-500':
                                                                errors[
                                                                    'mailingAddress.postCode'
                                                                ],
                                                        }"
                                                        placeholder="Post Code"
                                                        maxlength="20"
                                                    />
                                                    <span
                                                        v-if="
                                                            errors[
                                                                'mailingAddress.postCode'
                                                            ]
                                                        "
                                                        class="mt-1 block text-xs text-red-500"
                                                        >{{
                                                            errors[
                                                                'mailingAddress.postCode'
                                                            ]
                                                        }}</span
                                                    >
                                                </div>
                                            </div>
                                        </div>
                                    </Transition>

                                    <div class="mb-5">
                                        <label
                                            class="mb-1 block text-sm font-semibold text-slate-700"
                                            >Who do you currently see for your
                                            General Dentist Check up?</label
                                        >
                                        <input
                                            type="text"
                                            v-model="formData.generalDentist"
                                            class="v-input"
                                            placeholder="Dentist Name"
                                            maxlength="255"
                                        />
                                    </div>

                                    <!-- Familial Status (Only when Patient is not financially responsible) -->
                                    <Transition name="fade-slide">
                                        <div
                                            v-if="
                                                formData.financiallyResponsible ===
                                                'No'
                                            "
                                            class="mb-6 space-y-6"
                                        >
                                            <div>
                                                <label
                                                    class="mb-1 block text-sm font-semibold text-slate-700"
                                                    >Familial Status
                                                    <span class="text-red-500"
                                                        >*</span
                                                    ></label
                                                >
                                                <select
                                                    id="field-familialStatus"
                                                    v-model="
                                                        formData.familialStatus
                                                    "
                                                    class="v-input bg-white"
                                                    :class="{
                                                        'border-red-500 focus:border-red-500 focus:ring-red-500':
                                                            errors.familialStatus,
                                                    }"
                                                >
                                                    <option value="" disabled>
                                                        Select...
                                                    </option>
                                                    <option
                                                        value="Single/Never married"
                                                    >
                                                        2 Parents (ie. Primary &
                                                        Secondary Responsible
                                                        Parties details
                                                        required)
                                                    </option>
                                                    <option
                                                        value="Living with partner"
                                                    >
                                                        Single Parent with Sole
                                                        Custody (ie. Only one
                                                        Responsible Party)
                                                    </option>
                                                    <option value="Married">
                                                        Single Parent with
                                                        Partial Custody (ie.
                                                        Both Primary Responsible
                                                        Party & Secondary
                                                        Responsible Party
                                                        Details Required)
                                                    </option>
                                                </select>
                                                <span
                                                    v-if="errors.familialStatus"
                                                    class="mt-1 block text-xs text-red-500"
                                                    >{{
                                                        errors.familialStatus
                                                    }}</span
                                                >
                                            </div>
                                        </div>
                                    </Transition>

                                    <!-- Primary Responsible Party Section -->
                                    <Transition name="fade-slide">
                                        <div
                                            v-if="
                                                formData.financiallyResponsible ===
                                                'No'
                                            "
                                            class="mb-6 rounded-xl border border-slate-200 bg-slate-50 p-6"
                                        >
                                            <h4
                                                class="mb-4 border-b pb-2 text-lg font-bold text-slate-800"
                                            >
                                                Primary Responsible Party
                                            </h4>

                                            <div
                                                class="mb-4 grid grid-cols-1 gap-4 md:grid-cols-2"
                                            >
                                                <div>
                                                    <label
                                                        class="mb-1 block text-sm font-semibold text-slate-700"
                                                        >Relationship to
                                                        Patient</label
                                                    >
                                                    <input
                                                        type="text"
                                                        v-model="
                                                            formData
                                                                .primaryParty
                                                                .relationship
                                                        "
                                                        class="v-input bg-white"
                                                        placeholder="e.g. Mother, Father, Guardian"
                                                        maxlength="255"
                                                    />
                                                </div>
                                            </div>

                                            <div
                                                class="mb-4 grid grid-cols-1 gap-4 md:grid-cols-2"
                                            >
                                                <div>
                                                    <label
                                                        class="mb-1 block text-sm font-semibold text-slate-700"
                                                        >First Name
                                                        <span
                                                            class="text-red-500"
                                                            >*</span
                                                        ></label
                                                    >
                                                    <input
                                                        id="field-primaryParty_firstName"
                                                        type="text"
                                                        v-model="
                                                            formData
                                                                .primaryParty
                                                                .firstName
                                                        "
                                                        class="v-input bg-white"
                                                        :class="{
                                                            'border-red-500 focus:border-red-500 focus:ring-red-500':
                                                                errors[
                                                                    'primaryParty.firstName'
                                                                ],
                                                        }"
                                                        maxlength="255"
                                                    />
                                                    <span
                                                        v-if="
                                                            errors[
                                                                'primaryParty.firstName'
                                                            ]
                                                        "
                                                        class="mt-1 block text-xs text-red-500"
                                                        >{{
                                                            errors[
                                                                'primaryParty.firstName'
                                                            ]
                                                        }}</span
                                                    >
                                                </div>
                                                <div>
                                                    <label
                                                        class="mb-1 block text-sm font-semibold text-slate-700"
                                                        >Last Name
                                                        <span
                                                            class="text-red-500"
                                                            >*</span
                                                        ></label
                                                    >
                                                    <input
                                                        id="field-primaryParty_lastName"
                                                        type="text"
                                                        v-model="
                                                            formData
                                                                .primaryParty
                                                                .lastName
                                                        "
                                                        class="v-input bg-white"
                                                        :class="{
                                                            'border-red-500 focus:border-red-500 focus:ring-red-500':
                                                                errors[
                                                                    'primaryParty.lastName'
                                                                ],
                                                        }"
                                                        maxlength="255"
                                                    />
                                                    <span
                                                        v-if="
                                                            errors[
                                                                'primaryParty.lastName'
                                                            ]
                                                        "
                                                        class="mt-1 block text-xs text-red-500"
                                                        >{{
                                                            errors[
                                                                'primaryParty.lastName'
                                                            ]
                                                        }}</span
                                                    >
                                                </div>
                                            </div>

                                            <div
                                                class="mb-4 grid grid-cols-1 gap-4 md:grid-cols-3"
                                            >
                                                <div>
                                                    <label
                                                        class="mb-1 block text-sm font-semibold text-slate-700"
                                                        >Mobile Phone
                                                        <span
                                                            class="text-red-500"
                                                            >*</span
                                                        ></label
                                                    >
                                                    <input
                                                        id="field-primaryParty_mobile"
                                                        type="text"
                                                        v-model="
                                                            formData
                                                                .primaryParty
                                                                .mobile
                                                        "
                                                        class="v-input bg-white"
                                                        :class="{
                                                            'border-red-500 focus:border-red-500 focus:ring-red-500':
                                                                errors[
                                                                    'primaryParty.mobile'
                                                                ],
                                                        }"
                                                        placeholder="0400 000 000"
                                                        maxlength="20"
                                                    />
                                                    <span
                                                        v-if="
                                                            errors[
                                                                'primaryParty.mobile'
                                                            ]
                                                        "
                                                        class="mt-1 block text-xs text-red-500"
                                                        >{{
                                                            errors[
                                                                'primaryParty.mobile'
                                                            ]
                                                        }}</span
                                                    >
                                                </div>
                                                <div>
                                                    <label
                                                        class="mb-1 block text-sm font-semibold text-slate-700"
                                                        >Secondary Phone</label
                                                    >
                                                    <input
                                                        type="text"
                                                        v-model="
                                                            formData
                                                                .primaryParty
                                                                .secondaryPhone
                                                        "
                                                        class="v-input bg-white"
                                                        maxlength="20"
                                                    />
                                                </div>
                                                <div>
                                                    <label
                                                        class="mb-1 block text-sm font-semibold text-slate-700"
                                                        >Email Address
                                                        <span
                                                            class="text-red-500"
                                                            >*</span
                                                        ></label
                                                    >
                                                    <input
                                                        id="field-primaryParty_email"
                                                        type="email"
                                                        v-model="
                                                            formData
                                                                .primaryParty
                                                                .email
                                                        "
                                                        class="v-input bg-white"
                                                        :class="{
                                                            'border-red-500 focus:border-red-500 focus:ring-red-500':
                                                                errors[
                                                                    'primaryParty.email'
                                                                ],
                                                        }"
                                                        maxlength="255"
                                                    />
                                                    <span
                                                        v-if="
                                                            errors[
                                                                'primaryParty.email'
                                                            ]
                                                        "
                                                        class="mt-1 block text-xs text-red-500"
                                                        >{{
                                                            errors[
                                                                'primaryParty.email'
                                                            ]
                                                        }}</span
                                                    >
                                                </div>
                                            </div>

                                            <div>
                                                <label
                                                    class="mb-1 block text-sm font-semibold text-slate-700"
                                                    >Mailing Address</label
                                                >
                                                <input
                                                    type="text"
                                                    v-model="
                                                        formData.primaryParty
                                                            .address.line1
                                                    "
                                                    class="v-input mb-3 bg-white"
                                                    placeholder="Address Line 1"
                                                    maxlength="255"
                                                />
                                                <input
                                                    type="text"
                                                    v-model="
                                                        formData.primaryParty
                                                            .address.line2
                                                    "
                                                    class="v-input mb-3 bg-white"
                                                    placeholder="Address Line 2"
                                                    maxlength="255"
                                                />
                                                <div
                                                    class="grid grid-cols-2 gap-4"
                                                >
                                                    <input
                                                        type="text"
                                                        v-model="
                                                            formData
                                                                .primaryParty
                                                                .address.suburb
                                                        "
                                                        class="v-input bg-white"
                                                        placeholder="Suburb"
                                                        maxlength="255"
                                                    />
                                                    <input
                                                        type="text"
                                                        v-model="
                                                            formData
                                                                .primaryParty
                                                                .address
                                                                .postCode
                                                        "
                                                        class="v-input bg-white"
                                                        placeholder="Post Code"
                                                        maxlength="20"
                                                    />
                                                </div>
                                            </div>
                                        </div>
                                    </Transition>

                                    <!-- Secondary Responsible Party Section (Always Visible) -->
                                    <div
                                        class="mb-6 rounded-xl border border-slate-200 bg-slate-50 p-6"
                                    >
                                        <div
                                            class="mb-4 flex items-center justify-between border-b pb-2"
                                        >
                                            <h4
                                                class="text-lg font-bold text-slate-800"
                                            >
                                                Secondary Responsible Party
                                            </h4>
                                            <span
                                                class="rounded bg-slate-200 px-2.5 py-0.5 text-xs font-semibold uppercase tracking-wide text-slate-600"
                                            >
                                                Optional
                                            </span>
                                        </div>

                                        <div
                                            class="mb-4 grid grid-cols-1 gap-4 md:grid-cols-2"
                                        >
                                            <div>
                                                <label
                                                    class="mb-1 block text-sm font-semibold text-slate-700"
                                                    >Relationship to
                                                    Patient</label
                                                >
                                                <input
                                                    type="text"
                                                    v-model="
                                                        formData.secondaryParty
                                                            .relationship
                                                    "
                                                    class="v-input bg-white"
                                                    placeholder="e.g. Father, Step-parent"
                                                    maxlength="255"
                                                />
                                            </div>
                                        </div>

                                        <div
                                            class="mb-4 grid grid-cols-1 gap-4 md:grid-cols-2"
                                        >
                                            <div>
                                                <label
                                                    class="mb-1 block text-sm font-semibold text-slate-700"
                                                    >First Name</label
                                                >
                                                <input
                                                    type="text"
                                                    v-model="
                                                        formData.secondaryParty
                                                            .firstName
                                                    "
                                                    class="v-input bg-white"
                                                    maxlength="255"
                                                />
                                            </div>
                                            <div>
                                                <label
                                                    class="mb-1 block text-sm font-semibold text-slate-700"
                                                    >Last Name</label
                                                >
                                                <input
                                                    type="text"
                                                    v-model="
                                                        formData.secondaryParty
                                                            .lastName
                                                    "
                                                    class="v-input bg-white"
                                                    maxlength="255"
                                                />
                                            </div>
                                        </div>

                                        <div
                                            class="mb-4 grid grid-cols-1 gap-4 md:grid-cols-3"
                                        >
                                            <div>
                                                <label
                                                    class="mb-1 block text-sm font-semibold text-slate-700"
                                                    >Mobile Phone</label
                                                >
                                                <input
                                                    type="text"
                                                    v-model="
                                                        formData.secondaryParty
                                                            .mobile
                                                    "
                                                    class="v-input bg-white"
                                                    placeholder="0400 000 000"
                                                    maxlength="20"
                                                />
                                            </div>
                                            <div>
                                                <label
                                                    class="mb-1 block text-sm font-semibold text-slate-700"
                                                    >Secondary Phone</label
                                                >
                                                <input
                                                    type="text"
                                                    v-model="
                                                        formData.secondaryParty
                                                            .secondaryPhone
                                                    "
                                                    class="v-input bg-white"
                                                    maxlength="20"
                                                />
                                            </div>
                                            <div>
                                                <label
                                                    class="mb-1 block text-sm font-semibold text-slate-700"
                                                    >Email Address</label
                                                >
                                                <input
                                                    type="email"
                                                    v-model="
                                                        formData.secondaryParty
                                                            .email
                                                    "
                                                    class="v-input bg-white"
                                                    maxlength="255"
                                                />
                                            </div>
                                        </div>

                                        <div class="mb-4">
                                            <label
                                                class="mb-2 block text-sm font-semibold text-slate-700"
                                                >Is address same as Primary
                                                Responsible Party?</label
                                            >
                                            <div class="flex gap-4">
                                                <label
                                                    class="flex cursor-pointer items-center gap-2"
                                                >
                                                    <input
                                                        type="radio"
                                                        v-model="
                                                            formData
                                                                .secondaryParty
                                                                .sameAsPrimary
                                                        "
                                                        value="Yes"
                                                        class="custom-check"
                                                    />
                                                    Yes
                                                </label>
                                                <label
                                                    class="flex cursor-pointer items-center gap-2"
                                                >
                                                    <input
                                                        type="radio"
                                                        v-model="
                                                            formData
                                                                .secondaryParty
                                                                .sameAsPrimary
                                                        "
                                                        value="No"
                                                        class="custom-check"
                                                    />
                                                    No
                                                </label>
                                            </div>
                                        </div>

                                        <Transition name="fade-slide">
                                            <div
                                                v-if="
                                                    formData.secondaryParty
                                                        .sameAsPrimary === 'No'
                                                "
                                                class="mb-4"
                                            >
                                                <label
                                                    class="mb-1 block text-sm font-semibold text-slate-700"
                                                    >Mailing Address</label
                                                >
                                                <input
                                                    type="text"
                                                    v-model="
                                                        formData.secondaryParty
                                                            .address.line1
                                                    "
                                                    class="v-input mb-3 bg-white"
                                                    placeholder="Address Line 1"
                                                    maxlength="255"
                                                />
                                                <input
                                                    type="text"
                                                    v-model="
                                                        formData.secondaryParty
                                                            .address.line2
                                                    "
                                                    class="v-input mb-3 bg-white"
                                                    placeholder="Address Line 2"
                                                    maxlength="255"
                                                />
                                                <div
                                                    class="grid grid-cols-2 gap-4"
                                                >
                                                    <input
                                                        type="text"
                                                        v-model="
                                                            formData
                                                                .secondaryParty
                                                                .address.suburb
                                                        "
                                                        class="v-input bg-white"
                                                        placeholder="Suburb"
                                                        maxlength="255"
                                                    />
                                                    <input
                                                        type="text"
                                                        v-model="
                                                            formData
                                                                .secondaryParty
                                                                .address
                                                                .postCode
                                                        "
                                                        class="v-input bg-white"
                                                        placeholder="Post Code"
                                                        maxlength="20"
                                                    />
                                                </div>
                                            </div>
                                        </Transition>

                                        <div
                                            class="mt-4 border-t border-slate-200 pt-4"
                                        >
                                            <label
                                                class="flex cursor-pointer items-center gap-2 text-sm font-medium text-slate-700"
                                            >
                                                <input
                                                    type="checkbox"
                                                    v-model="
                                                        formData.secondaryParty
                                                            .releaseInfo
                                                    "
                                                    true-value="Yes"
                                                    false-value="No"
                                                    class="custom-check"
                                                />
                                                I consent to release financial
                                                and dental information to the
                                                Secondary Responsible Party.
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <div
                                    class="rounded-xl border border-slate-200 bg-slate-50 p-6"
                                >
                                    <h3
                                        class="mb-1 text-lg font-bold text-slate-800"
                                    >
                                        Health Insurance Information
                                    </h3>
                                    <p
                                        class="mb-4 text-sm font-medium text-slate-500"
                                    >
                                        *Skip this if you do not have Private
                                        Health Cover*
                                    </p>

                                    <div
                                        class="mb-5 grid grid-cols-1 gap-5 md:grid-cols-2"
                                    >
                                        <div>
                                            <label
                                                class="mb-1 block text-sm font-semibold text-slate-700"
                                                >Which Private Insurance Company
                                                are you with?</label
                                            >
                                            <select
                                                v-model="
                                                    formData.insurance.company
                                                "
                                                class="v-input bg-white"
                                            >
                                                <option value="">
                                                    Select...
                                                </option>
                                                <option value="BUPA">
                                                    BUPA
                                                </option>
                                                <option value="NIB">NIB</option>
                                                <option value="HCF">HCF</option>
                                                <option value="Medibank">
                                                    Medibank
                                                </option>
                                                <option value="CBHS">
                                                    CBHS
                                                </option>
                                                <option value="Other">
                                                    Other
                                                </option>
                                            </select>
                                        </div>
                                        <div>
                                            <label
                                                class="mb-2 block text-sm font-semibold text-slate-700"
                                                >Do you have Hospital
                                                Cover?</label
                                            >
                                            <div class="flex gap-4">
                                                <label
                                                    class="flex cursor-pointer items-center gap-2"
                                                >
                                                    <input
                                                        type="radio"
                                                        v-model="
                                                            formData.insurance
                                                                .hospitalCover
                                                        "
                                                        value="Yes"
                                                        class="custom-check"
                                                    />Yes
                                                </label>
                                                <label
                                                    class="flex cursor-pointer items-center gap-2"
                                                >
                                                    <input
                                                        type="radio"
                                                        v-model="
                                                            formData.insurance
                                                                .hospitalCover
                                                        "
                                                        value="No"
                                                        class="custom-check"
                                                    />No
                                                </label>
                                                <label
                                                    class="flex cursor-pointer items-center gap-2"
                                                >
                                                    <input
                                                        type="radio"
                                                        v-model="
                                                            formData.insurance
                                                                .hospitalCover
                                                        "
                                                        value="I don't know"
                                                        class="custom-check"
                                                    />I don't know
                                                </label>
                                            </div>
                                        </div>
                                    </div>

                                    <div>
                                        <label
                                            class="mb-2 block text-sm font-semibold text-slate-700"
                                            >Do you have Orthodontic
                                            Cover?</label
                                        >
                                        <div class="flex flex-col gap-2">
                                            <label
                                                class="flex cursor-pointer items-center gap-2"
                                            >
                                                <input
                                                    type="radio"
                                                    v-model="
                                                        formData.insurance
                                                            .orthoCover
                                                    "
                                                    value="Yes, and it is ACTIVE"
                                                    class="custom-check"
                                                />
                                                Yes, and it is ACTIVE (I have
                                                passed all waiting periods)
                                            </label>
                                            <label
                                                class="flex cursor-pointer items-center gap-2"
                                            >
                                                <input
                                                    type="radio"
                                                    v-model="
                                                        formData.insurance
                                                            .orthoCover
                                                    "
                                                    value="Yes, but it has a waiting period"
                                                    class="custom-check"
                                                />
                                                Yes, but it has a waiting period
                                                / I am not sure
                                            </label>
                                            <label
                                                class="flex cursor-pointer items-center gap-2"
                                            >
                                                <input
                                                    type="radio"
                                                    v-model="
                                                        formData.insurance
                                                            .orthoCover
                                                    "
                                                    value="No / I don't know / I don't have cover"
                                                    class="custom-check"
                                                />
                                                No / I don't know / I don't have
                                                cover
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div
                                class="flex justify-end border-t border-slate-100 pt-6"
                            >
                                <button
                                    type="button"
                                    @click="nextStep"
                                    class="btn-primary"
                                >
                                    Next
                                </button>
                            </div>
                        </div>

                        <div v-else-if="currentStep === 2" key="step2">
                            <div class="mb-10">
                                <h3
                                    class="text-primary mb-4 text-lg font-semibold"
                                >
                                    Medical History
                                </h3>
                                <p class="mb-6 font-medium text-slate-600">
                                    Please tick if you have EVER had any of the
                                    following:
                                </p>

                                <div class="mb-8 space-y-3">
                                    <div
                                        v-for="condition in medicalConditionsConfig"
                                        :key="condition.id"
                                    >
                                        <label
                                            class="group flex cursor-pointer items-start gap-3"
                                        >
                                            <input
                                                type="checkbox"
                                                v-model="
                                                    formData.medicalHistory[
                                                        condition.id
                                                    ].checked
                                                "
                                                class="custom-check mt-1"
                                            />
                                            <span
                                                class="text-sm font-medium text-slate-700"
                                                >{{ condition.label }}</span
                                            >
                                        </label>

                                        <transition name="fade-slide">
                                            <div
                                                v-if="
                                                    formData.medicalHistory[
                                                        condition.id
                                                    ].checked
                                                "
                                                class="mb-5 ml-7 mt-2 rounded-lg border border-slate-200 bg-slate-50 p-4"
                                            >
                                                <div
                                                    v-if="
                                                        condition.extraType ===
                                                        'text'
                                                    "
                                                >
                                                    <label
                                                        class="mb-1 block text-sm font-semibold text-slate-700"
                                                        >{{
                                                            condition.extraLabel
                                                        }}</label
                                                    >
                                                    <input
                                                        type="text"
                                                        v-model="
                                                            formData
                                                                .medicalHistory[
                                                                condition.id
                                                            ].details
                                                        "
                                                        class="v-input bg-white"
                                                    />
                                                </div>

                                                <div
                                                    v-else-if="
                                                        condition.extraType ===
                                                        'select'
                                                    "
                                                >
                                                    <label
                                                        class="mb-1 block text-sm font-semibold text-slate-700"
                                                        >{{
                                                            condition.extraLabel
                                                        }}</label
                                                    >
                                                    <select
                                                        v-model="
                                                            formData
                                                                .medicalHistory[
                                                                condition.id
                                                            ].type
                                                        "
                                                        class="v-input bg-white"
                                                    >
                                                        <option
                                                            value=""
                                                            disabled
                                                        >
                                                            Select...
                                                        </option>
                                                        <option
                                                            v-for="opt in condition.options"
                                                            :key="opt"
                                                            :value="opt"
                                                        >
                                                            {{ opt }}
                                                        </option>
                                                    </select>

                                                    <transition
                                                        name="fade-slide"
                                                    >
                                                        <div
                                                            v-if="
                                                                formData
                                                                    .medicalHistory[
                                                                    condition.id
                                                                ].type ===
                                                                'Other'
                                                            "
                                                            class="mt-4"
                                                        >
                                                            <label
                                                                class="mb-1 block text-sm font-semibold text-slate-700"
                                                                >Please provide
                                                                more
                                                                details:</label
                                                            >
                                                            <input
                                                                type="text"
                                                                v-model="
                                                                    formData
                                                                        .medicalHistory[
                                                                        condition
                                                                            .id
                                                                    ].details
                                                                "
                                                                class="v-input bg-white"
                                                            />
                                                        </div>
                                                    </transition>
                                                </div>

                                                <div
                                                    v-else-if="
                                                        condition.extraType ===
                                                        'diabetes'
                                                    "
                                                    class="grid grid-cols-1 gap-5 md:grid-cols-2"
                                                >
                                                    <div>
                                                        <label
                                                            class="mb-2 block text-sm font-semibold text-slate-700"
                                                            >Type</label
                                                        >
                                                        <div class="flex gap-4">
                                                            <label
                                                                class="flex cursor-pointer items-center gap-2"
                                                            >
                                                                <input
                                                                    type="radio"
                                                                    v-model="
                                                                        formData
                                                                            .medicalHistory[
                                                                            condition
                                                                                .id
                                                                        ].type
                                                                    "
                                                                    value="Insulin dependent"
                                                                    class="custom-check"
                                                                />
                                                                Insulin
                                                                dependent
                                                            </label>
                                                            <label
                                                                class="flex cursor-pointer items-center gap-2"
                                                            >
                                                                <input
                                                                    type="radio"
                                                                    v-model="
                                                                        formData
                                                                            .medicalHistory[
                                                                            condition
                                                                                .id
                                                                        ].type
                                                                    "
                                                                    value="Non-insulin dependent"
                                                                    class="custom-check"
                                                                />
                                                                Non-insulin
                                                                dependent
                                                            </label>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label
                                                            class="mb-2 block text-sm font-semibold text-slate-700"
                                                            >Status</label
                                                        >
                                                        <div class="flex gap-4">
                                                            <label
                                                                class="flex cursor-pointer items-center gap-2"
                                                            >
                                                                <input
                                                                    type="radio"
                                                                    v-model="
                                                                        formData
                                                                            .medicalHistory[
                                                                            condition
                                                                                .id
                                                                        ].status
                                                                    "
                                                                    value="Well controlled"
                                                                    class="custom-check"
                                                                />
                                                                Well controlled
                                                            </label>
                                                            <label
                                                                class="flex cursor-pointer items-center gap-2"
                                                            >
                                                                <input
                                                                    type="radio"
                                                                    v-model="
                                                                        formData
                                                                            .medicalHistory[
                                                                            condition
                                                                                .id
                                                                        ].status
                                                                    "
                                                                    value="Uncontrolled"
                                                                    class="custom-check"
                                                                />
                                                                Uncontrolled
                                                            </label>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div
                                                    v-else-if="
                                                        condition.extraType ===
                                                        'speech'
                                                    "
                                                >
                                                    <label
                                                        class="mb-2 block text-sm font-semibold text-slate-700"
                                                        >History of Speech
                                                        Therapy</label
                                                    >
                                                    <div
                                                        class="flex flex-wrap gap-4"
                                                    >
                                                        <label
                                                            class="flex cursor-pointer items-center gap-2"
                                                        >
                                                            <input
                                                                type="radio"
                                                                v-model="
                                                                    formData
                                                                        .medicalHistory[
                                                                        condition
                                                                            .id
                                                                    ]
                                                                        .therapyHistory
                                                                "
                                                                value="Yes and it has been successful"
                                                                class="custom-check"
                                                            />
                                                            Yes and it has been
                                                            successful
                                                        </label>
                                                        <label
                                                            class="flex cursor-pointer items-center gap-2"
                                                        >
                                                            <input
                                                                type="radio"
                                                                v-model="
                                                                    formData
                                                                        .medicalHistory[
                                                                        condition
                                                                            .id
                                                                    ]
                                                                        .therapyHistory
                                                                "
                                                                value="Currently attending"
                                                                class="custom-check"
                                                            />
                                                            Currently attending
                                                        </label>
                                                        <label
                                                            class="flex cursor-pointer items-center gap-2"
                                                        >
                                                            <input
                                                                type="radio"
                                                                v-model="
                                                                    formData
                                                                        .medicalHistory[
                                                                        condition
                                                                            .id
                                                                    ]
                                                                        .therapyHistory
                                                                "
                                                                value="I have never been"
                                                                class="custom-check"
                                                            />
                                                            I have never been
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                        </transition>
                                    </div>
                                </div>

                                <div
                                    class="space-y-4 border-t border-slate-100 pt-6"
                                >
                                    <div>
                                        <label
                                            class="mb-1 block text-sm font-semibold text-slate-700"
                                            >Allergies (please list if
                                            applicable)</label
                                        >
                                        <input
                                            type="text"
                                            v-model="formData.allergies"
                                            class="v-input"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            class="mb-1 block text-sm font-semibold text-slate-700"
                                            >Please list any Drugs or
                                            Medications you are taking...</label
                                        >
                                        <textarea
                                            v-model="formData.medications"
                                            rows="3"
                                            class="v-input resize-y"
                                        ></textarea>
                                    </div>
                                </div>
                            </div>
                            <div
                                class="flex items-center justify-between border-t border-slate-100 pt-6"
                            >
                                <button
                                    type="button"
                                    @click="prevStep"
                                    class="btn-secondary"
                                >
                                    Back
                                </button>
                                <button
                                    type="button"
                                    @click="nextStep"
                                    class="btn-primary"
                                >
                                    Next
                                </button>
                            </div>
                        </div>

                        <div v-else-if="currentStep === 3" key="step3">
                            <div class="mb-10">
                                <h3
                                    class="text-primary mb-4 text-lg font-semibold uppercase"
                                >
                                    Dental History - Please indicate YES if you
                                    have EVER had any of the following:
                                </h3>

                                <div class="mt-8 space-y-4">
                                    <div
                                        v-for="(
                                            question, key
                                        ) in dentalQuestions"
                                        :key="key"
                                        class="min-h-18 grid grid-cols-1 items-start gap-4 md:grid-cols-2"
                                    >
                                        <div>
                                            <label
                                                class="mb-2 block text-sm font-semibold text-slate-700"
                                                >{{ question.label }}</label
                                            >
                                            <div class="flex gap-4">
                                                <label
                                                    class="flex cursor-pointer items-center gap-2"
                                                >
                                                    <input
                                                        type="radio"
                                                        v-model="
                                                            formData.dental[key]
                                                        "
                                                        value="Yes"
                                                        class="custom-check"
                                                    />
                                                    Yes
                                                </label>
                                                <label
                                                    class="flex cursor-pointer items-center gap-2"
                                                >
                                                    <input
                                                        type="radio"
                                                        v-model="
                                                            formData.dental[key]
                                                        "
                                                        value="No"
                                                        class="custom-check"
                                                    />
                                                    No
                                                </label>
                                            </div>
                                        </div>

                                        <div>
                                            <transition name="fade-slide">
                                                <div
                                                    v-if="
                                                        question.extraType &&
                                                        (formData.dental[
                                                            key
                                                        ] === 'Yes' ||
                                                            question.alwaysShowExtra)
                                                    "
                                                >
                                                    <label
                                                        class="mb-1 block text-sm font-semibold text-slate-700"
                                                    >
                                                        {{
                                                            question.extraLabel
                                                        }}
                                                        <span
                                                            v-if="
                                                                question.extraSubLabel
                                                            "
                                                            class="mt-1 block text-xs font-normal text-slate-500"
                                                            >{{
                                                                question.extraSubLabel
                                                            }}</span
                                                        >
                                                    </label>
                                                    <input
                                                        v-if="
                                                            question.extraType ===
                                                            'text'
                                                        "
                                                        type="text"
                                                        v-model="
                                                            formData.dental[
                                                                key + 'Details'
                                                            ]
                                                        "
                                                        class="v-input"
                                                    />
                                                    <input
                                                        v-else-if="
                                                            question.extraType ===
                                                            'date'
                                                        "
                                                        type="date"
                                                        v-model="
                                                            formData.dental
                                                                .lastDentistVisit
                                                        "
                                                        class="v-input max-w-sm"
                                                    />
                                                </div>
                                            </transition>
                                        </div>
                                    </div>
                                </div>

                                <div
                                    class="mt-10 grid grid-cols-1 gap-5 rounded-xl border border-slate-200 bg-slate-50 p-6 md:grid-cols-2"
                                >
                                    <div class="grid-cols-5">
                                        <label
                                            class="mb-1 block text-sm font-semibold text-slate-700"
                                            >Signature
                                            <span class="text-red-500"
                                                >*</span
                                            ></label
                                        >
                                        <div
                                            id="field-signature"
                                            tabindex="-1"
                                            class="outline-none"
                                        >
                                            <Vue3Signature
                                                ref="signature"
                                                :sigOption="options"
                                                :w="'600px'"
                                                :h="'400px'"
                                                :class="{
                                                    'rounded-lg border border-red-500':
                                                        errors.signature,
                                                }"
                                            />
                                            <span
                                                v-if="errors.signature"
                                                class="mt-1 block text-xs text-red-500"
                                                >{{ errors.signature }}</span
                                            >
                                            <div class="buttons mt-2">
                                                <button
                                                    class="mr-2 rounded-full bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] px-4 py-2 font-bold text-white transition-all hover:scale-105 hover:shadow-md"
                                                    @click.prevent="clear"
                                                >
                                                    Clear
                                                </button>
                                                <button
                                                    class="rounded-full bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] px-4 py-2 font-bold text-white transition-all hover:scale-105 hover:shadow-md"
                                                    @click.prevent="undo"
                                                >
                                                    Undo
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div
                                        class="ml-10 grid-cols-1 justify-end self-center"
                                    >
                                        <label
                                            class="mb-1 block text-sm font-semibold text-slate-700"
                                            >Today's date</label
                                        >
                                        <span>{{ today }}</span>
                                    </div>
                                </div>
                            </div>
                            <div
                                class="flex items-center justify-between border-t border-slate-100 pt-6"
                            >
                                <button
                                    type="button"
                                    @click="prevStep"
                                    class="btn-secondary"
                                >
                                    Back
                                </button>
                                <button
                                    type="button"
                                    @click="nextStep"
                                    class="btn-primary"
                                >
                                    Next
                                </button>
                            </div>
                        </div>

                        <div v-else-if="currentStep === 4" key="step4">
                            <div class="mb-10">
                                <h3
                                    class="text-primary mb-4 text-lg font-semibold"
                                >
                                    Photos & X-rays
                                </h3>

                                <div class="mb-6">
                                    <label
                                        class="mb-2 block text-sm font-semibold text-slate-700"
                                        >Do you want to add photos, x-rays, or a
                                        referral, and any other paperwork to
                                        your submission for the orthodontist to
                                        review?</label
                                    >
                                    <div class="flex gap-4">
                                        <label
                                            class="flex cursor-pointer items-center gap-2"
                                        >
                                            <input
                                                type="radio"
                                                v-model="formData.addPhotos"
                                                value="Yes"
                                                class="custom-check"
                                            />
                                            Yes
                                        </label>
                                        <label
                                            class="flex cursor-pointer items-center gap-2"
                                        >
                                            <input
                                                type="radio"
                                                v-model="formData.addPhotos"
                                                value="No"
                                                class="custom-check"
                                            />
                                            No
                                        </label>
                                    </div>
                                </div>

                                <transition name="fade-slide">
                                    <div v-if="formData.addPhotos === 'Yes'">
                                        <img
                                            src="/images/form/sample_photo.png"
                                            alt=""
                                            class="w-full"
                                        />
                                        <div
                                            class="mb-6 rounded-lg bg-blue-50 p-4 text-sm font-medium text-blue-800"
                                        >
                                            <strong>Helpful Link:</strong>
                                            <a
                                                href="https://youtu.be/T5B7y9Dk9jI?t=105"
                                                target="_blank"
                                                class="underline"
                                                >Here is a link to a Youtube
                                                video that will help you take
                                                great photos at home!</a
                                            >
                                        </div>

                                        <div
                                            class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3"
                                        >
                                            <div
                                                v-for="(
                                                    label, key
                                                ) in photoFields"
                                                :key="key"
                                                class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-center transition-colors hover:bg-slate-100"
                                            >
                                                <label
                                                    class="mb-3 block h-10 text-sm font-semibold text-slate-700"
                                                    >{{ label }}</label
                                                >
                                                <input
                                                    type="file"
                                                    @change="
                                                        handleFileUpload(
                                                            $event.target as HTMLInputElement,
                                                            key,
                                                        )
                                                    "
                                                    class="file:bg-primaryLight file:text-primary block w-full cursor-pointer file:mr-4 file:rounded-full file:border-0 file:px-4 file:py-2 file:text-sm file:font-semibold hover:file:bg-blue-100"
                                                />
                                            </div>
                                        </div>
                                    </div>
                                </transition>

                                <div
                                    class="mt-8 border-t border-slate-100 pt-6"
                                >
                                    <label
                                        class="mb-1 block text-sm font-semibold text-slate-700"
                                        >Questions, Give credit to a referrer,
                                        or Add Notes and General Feedback,
                                        etc...</label
                                    >
                                    <p class="mb-2 text-xs text-slate-500">
                                        Feel free to ask any questions or type
                                        any notes to us in this area.
                                    </p>
                                    <textarea
                                        v-model="formData.additionalNotes"
                                        rows="4"
                                        class="v-input resize-y"
                                    ></textarea>
                                </div>
                            </div>
                            <div
                                class="flex items-center justify-between border-t border-slate-100 pt-6"
                            >
                                <button
                                    type="button"
                                    @click="prevStep"
                                    class="btn-secondary"
                                >
                                    Back
                                </button>
                                <button
                                    type="button"
                                    @click="nextStep"
                                    class="btn-primary"
                                >
                                    Next
                                </button>
                            </div>
                        </div>

                        <div v-else-if="currentStep === 5" key="step5">
                            <div class="mb-10 space-y-10">
                                <div
                                    v-for="(consent, index) in consentSections"
                                    :key="index"
                                    class="overflow-hidden rounded-xl border border-slate-200"
                                >
                                    <div
                                        class="border-b border-slate-200 bg-slate-100 px-6 py-4"
                                    >
                                        <h3
                                            class="text-lg font-bold text-slate-800"
                                        >
                                            {{ consent.title }}
                                        </h3>
                                    </div>
                                    <div class="p-6">
                                        <!-- Transcribed Text Container -->
                                        <div
                                            class="mb-6 max-h-[450px] space-y-4 overflow-y-auto rounded-lg border border-slate-200 bg-slate-50 p-6 text-sm leading-relaxed text-slate-700 shadow-inner"
                                        >
                                            <!-- APPOINTMENT POLICY -->
                                            <div
                                                v-if="
                                                    consent.key ===
                                                    'appointmentPolicy'
                                                "
                                                class="space-y-3"
                                            >
                                                <p>
                                                    Thank you for choosing
                                                    Bright Smiles to take care
                                                    of your family's orthodontic
                                                    needs. Please be aware of
                                                    the following:
                                                </p>
                                                <ul
                                                    class="list-disc space-y-2 pl-5"
                                                >
                                                    <li>
                                                        Our goal is to offer you
                                                        the best treatment at an
                                                        affordable price, in the
                                                        most convenient way,
                                                        however, it may not
                                                        always be possible to
                                                        see you at your
                                                        preferred time.
                                                    </li>
                                                    <li>
                                                        You should also know
                                                        that even though Dr Tai
                                                        may see patients at
                                                        several locations, the
                                                        one closest to your
                                                        address is the location
                                                        you are accepting
                                                        treatment at.
                                                    </li>
                                                    <li>
                                                        Although we may be able
                                                        to see you at a
                                                        different location, this
                                                        is solely at the
                                                        discretion of Dr Tai.
                                                        Not all procedures are
                                                        performed at all
                                                        locations, and changes
                                                        to your location where
                                                        allowed may incur
                                                        additional costs.
                                                    </li>
                                                    <li>
                                                        Please take measures to
                                                        remember the details of
                                                        your appointments and
                                                        attend on time. We do
                                                        send reminders, however,
                                                        technological errors can
                                                        occur, so it is not
                                                        always possible for us
                                                        to do so.
                                                    </li>
                                                    <li>
                                                        Our orthodontic
                                                        appointments are
                                                        normally scheduled with
                                                        1, 2, or 3 month
                                                        <strong
                                                            >intervals. It is
                                                            your responsibility
                                                            to book these
                                                            visits</strong
                                                        >
                                                        as directed by our
                                                        clinic. These
                                                        appointments are at our
                                                        clinic and should be
                                                        scheduled in advance and
                                                        at the end of each
                                                        visit.
                                                    </li>
                                                    <li>
                                                        If you miss or cancel
                                                        your appointment it is
                                                        your responsibility to
                                                        rebook this as close to
                                                        the original date as
                                                        possible to ensure
                                                        continuity of care.
                                                    </li>
                                                    <li>
                                                        Our goal is to do our
                                                        best for you.
                                                        <strong
                                                            >Please report any
                                                            breakages as soon as
                                                            they occur</strong
                                                        >, so that your
                                                        treatment is not
                                                        compromised. The doctor
                                                        will also need to
                                                        allocate more time to
                                                        repair the breakage so
                                                        that other patients are
                                                        not waiting.
                                                    </li>
                                                    <li
                                                        class="font-semibold text-red-600"
                                                    >
                                                        We ask that you give us
                                                        a minimum of 24 hours'
                                                        notice to cancel or
                                                        reschedule an
                                                        appointment to enable us
                                                        to make the necessary
                                                        staffing and clinical
                                                        arrangements and to
                                                        avoid missed appointment
                                                        fees.
                                                    </li>
                                                    <li>
                                                        The Doctor/s are
                                                        committed to their
                                                        Continuing Professional
                                                        Development and they are
                                                        required to attend
                                                        overseas / interstate
                                                        congress meetings and
                                                        lectures. This may
                                                        disrupt the doctor/s
                                                        regular appointment
                                                        schedule, however, every
                                                        endeavour to minimise
                                                        disruption to patient
                                                        treatment will be made
                                                        where possible.
                                                    </li>
                                                </ul>
                                            </div>

                                            <!-- FINANCIAL CONSENT FORM (1) -->
                                            <div
                                                v-else-if="
                                                    consent.key ===
                                                    'financialConsent1'
                                                "
                                                class="space-y-4"
                                            >
                                                <p>
                                                    Thank you for the
                                                    opportunity to facilitate
                                                    your Orthodontic treatment.
                                                </p>
                                                <p>
                                                    Our Practice has a 'pay on
                                                    the day' policy. As such, we
                                                    would like to advise you of
                                                    the fees that may apply to
                                                    your appointments.
                                                </p>
                                                <p>
                                                    When booking your first
                                                    visit, a non-refundable
                                                    deposit of $50 is required.
                                                    This is credited to your
                                                    account and deducted from
                                                    your total fee on the day.
                                                </p>

                                                <div
                                                    class="overflow-x-auto rounded-lg border border-slate-200"
                                                >
                                                    <table
                                                        class="w-full text-left text-xs"
                                                    >
                                                        <thead
                                                            class="bg-slate-200 font-semibold text-slate-800"
                                                        >
                                                            <tr>
                                                                <th
                                                                    class="p-2.5"
                                                                >
                                                                    Procedure
                                                                </th>
                                                                <th
                                                                    class="p-2.5"
                                                                >
                                                                    Item Code
                                                                </th>
                                                                <th
                                                                    class="p-2.5"
                                                                >
                                                                    Fee
                                                                </th>
                                                            </tr>
                                                        </thead>
                                                        <tbody
                                                            class="divide-y divide-slate-200 bg-white"
                                                        >
                                                            <tr>
                                                                <td class="p-2">
                                                                    Initial
                                                                    Consultation
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #011
                                                                </td>
                                                                <td class="p-2">
                                                                    $150
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Extended
                                                                    Consultation
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #017
                                                                </td>
                                                                <td class="p-2">
                                                                    $200
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Digital
                                                                    Study Models
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #071 x
                                                                    2
                                                                </td>
                                                                <td class="p-2">
                                                                    $150 ($75
                                                                    upper and
                                                                    $75 lower)
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Photos
                                                                    Intraoral
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #072
                                                                </td>
                                                                <td class="p-2">
                                                                    $75
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Photos
                                                                    Extraoral
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #073
                                                                </td>
                                                                <td class="p-2">
                                                                    $75
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Diagnostic
                                                                    Modelling
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #074
                                                                </td>
                                                                <td class="p-2">
                                                                    $100 (move
                                                                    teeth to
                                                                    evaluate
                                                                    predicted
                                                                    outcomes)
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Panoramic
                                                                    Radiograph
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #037
                                                                </td>
                                                                <td class="p-2">
                                                                    $100
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Lateral
                                                                    Cephalogram
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #036
                                                                </td>
                                                                <td class="p-2">
                                                                    $100
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Cephalometric
                                                                    Analysis
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #081
                                                                </td>
                                                                <td class="p-2">
                                                                    $50
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Panoramic
                                                                    Analysis
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #082
                                                                </td>
                                                                <td class="p-2">
                                                                    $50
                                                                </td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </div>
                                                <p
                                                    class="text-xs italic text-slate-500"
                                                >
                                                    ***This may be discounted
                                                    depending on diagnostic
                                                    requirements
                                                </p>

                                                <h4
                                                    class="pt-2 font-bold text-slate-800"
                                                >
                                                    Deband records at the end of
                                                    your treatment:
                                                </h4>
                                                <div
                                                    class="overflow-x-auto rounded-lg border border-slate-200"
                                                >
                                                    <table
                                                        class="w-full divide-y divide-slate-200 bg-white text-left text-xs"
                                                    >
                                                        <tbody>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Consultation
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #011
                                                                </td>
                                                                <td class="p-2">
                                                                    $150
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Digital
                                                                    Study Models
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #071x2
                                                                </td>
                                                                <td class="p-2">
                                                                    $150 ($75
                                                                    upper and
                                                                    $75 lower)
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Photos
                                                                    Intraoral
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #072
                                                                </td>
                                                                <td class="p-2">
                                                                    $75
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Photos
                                                                    Extraoral
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #073
                                                                </td>
                                                                <td class="p-2">
                                                                    $75
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Panoramic
                                                                    Radiograph
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #037
                                                                </td>
                                                                <td class="p-2">
                                                                    $100
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Lateral
                                                                    Cephalogram
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #036
                                                                </td>
                                                                <td class="p-2">
                                                                    $100
                                                                </td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </div>

                                                <h4
                                                    class="pt-2 font-bold text-slate-800"
                                                >
                                                    Extra charges that may incur
                                                    during treatment if
                                                    required:
                                                </h4>
                                                <div
                                                    class="overflow-x-auto rounded-lg border border-slate-200"
                                                >
                                                    <table
                                                        class="w-full divide-y divide-slate-200 bg-white text-left text-xs"
                                                    >
                                                        <tbody>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Cephalometric
                                                                    Analysis
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #081
                                                                </td>
                                                                <td class="p-2">
                                                                    $50
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Panoramic
                                                                    Analysis
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #082
                                                                </td>
                                                                <td class="p-2">
                                                                    $50
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Simple
                                                                    Referral
                                                                    Letter
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #019
                                                                </td>
                                                                <td class="p-2">
                                                                    $50
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Referral
                                                                    Report
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #019
                                                                </td>
                                                                <td class="p-2">
                                                                    $200
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Reshaping of
                                                                    teeth
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #171
                                                                </td>
                                                                <td class="p-2">
                                                                    $30 (per
                                                                    tooth)
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Gingivectomy
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #231
                                                                </td>
                                                                <td class="p-2">
                                                                    $50 (per
                                                                    tooth)
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Plastic
                                                                    Retainer
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #811
                                                                </td>
                                                                <td class="p-2">
                                                                    $250 (per
                                                                    arch)
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="p-2">
                                                                    Bonded
                                                                    Retainer
                                                                </td>
                                                                <td class="p-2">
                                                                    Item #845
                                                                </td>
                                                                <td class="p-2">
                                                                    $500 (per
                                                                    arch)
                                                                </td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </div>

                                                <p
                                                    class="pt-1 font-semibold text-slate-800"
                                                >
                                                    Note: Most of the items that
                                                    are quoted above are
                                                    considered General Dental
                                                    codes
                                                </p>
                                                <p>
                                                    Please bring your Private
                                                    Health Insurer's card (e.g.,
                                                    Medibank, HBF, NIB, HCF,
                                                    etc) so that we can help you
                                                    claim on the day of your
                                                    appointment. Dr Tai reserves
                                                    the right to adjust the fees
                                                    whenever appropriate.
                                                </p>
                                                <p>
                                                    The fees above are
                                                    indicative of the associated
                                                    procedures and are
                                                    autonomous to any treatment
                                                    decisions you may make,
                                                    including whether or not to
                                                    proceed with treatment.
                                                </p>
                                            </div>

                                            <!-- FINANCIAL CONSENT (2) -->
                                            <div
                                                v-else-if="
                                                    consent.key ===
                                                    'financialConsent2'
                                                "
                                                class="space-y-4"
                                            >
                                                <p
                                                    class="font-semibold text-slate-800"
                                                >
                                                    You should be aware of the
                                                    following financial
                                                    obligations before agreeing
                                                    to proceeding with treatment
                                                </p>

                                                <h4
                                                    class="border-b pb-1 font-bold uppercase tracking-wide text-slate-800"
                                                >
                                                    ACCOUNTS
                                                </h4>
                                                <ul
                                                    class="list-disc space-y-2 pl-5"
                                                >
                                                    <li>
                                                        The
                                                        patient/parent/guardian
                                                        signing the financial
                                                        agreement is established
                                                        as the responsible party
                                                        for the patient,
                                                        including instances in
                                                        which a divorce decree
                                                        specifies shared
                                                        responsibilities.
                                                    </li>
                                                    <li>
                                                        I / We the person(s) who
                                                        have signed this
                                                        agreement as the
                                                        "guarantor/responsible
                                                        party" hereby guarantee
                                                        payment of the patients
                                                        account and all monies
                                                        owed by the patient to
                                                        the clinic.
                                                    </li>
                                                    <li>
                                                        If another person (e.g.
                                                        a relative) is nominated
                                                        or agrees to pay for
                                                        treatment, any monies
                                                        owing on the account
                                                        that are not paid by
                                                        this person whether it
                                                        be related to the
                                                        quotation or charges
                                                        accumulated during or
                                                        after the end of
                                                        treatment, will
                                                        automatically be the
                                                        responsibility of the
                                                        patient or
                                                        parent/guardian.
                                                    </li>
                                                    <li>
                                                        All accounts are
                                                        Pay-on-the-day unless
                                                        otherwise stipulated on
                                                        the contract terms.
                                                    </li>
                                                    <li>
                                                        For payments made
                                                        upfront we accept
                                                        Electronic Funds
                                                        Transfers (EFT), Credit
                                                        cards, Debit cards, and
                                                        Cash - Please ensure you
                                                        receive an itemized
                                                        receipt (especially for
                                                        Cash deposits) to ensure
                                                        staff are always able to
                                                        check that this money
                                                        has be accounted for
                                                        properly in our
                                                        reconciliation.
                                                    </li>
                                                    <li>
                                                        There will be a
                                                        <strong
                                                            >$25.00
                                                            charge</strong
                                                        >
                                                        for any Fees that you
                                                        are unable to pay on the
                                                        day, that are declined
                                                        by your financial
                                                        institution, or amounts
                                                        that are owing for each
                                                        month that it remains
                                                        outstanding.
                                                    </li>
                                                    <li>
                                                        <span
                                                            class="font-semibold text-red-600"
                                                            >Please remember to
                                                            bring your health
                                                            fund card to every
                                                            appointment as your
                                                            quoted fee does not
                                                            cover all aspects of
                                                            your
                                                            treatment;</span
                                                        ><span>
                                                            only the standard
                                                            orthodontics with
                                                            your nominated
                                                            appliance (e.g.
                                                            plate, clear
                                                            aligners, or
                                                            braces).
                                                        </span>
                                                        <strong
                                                            >We sincerely try
                                                            our best to ensure
                                                            there are no "hidden
                                                            fees", but it is not
                                                            always possible to
                                                            anticipate all
                                                            procedures that may
                                                            be required during
                                                            the several years
                                                            that it may take to
                                                            complete your
                                                            treatment.</strong
                                                        >
                                                        As a gesture of
                                                        goodwill, many
                                                        procedures that may be
                                                        required during this
                                                        time may be discounted
                                                        significantly during
                                                        treatment if you have
                                                        remembered to bring your
                                                        health fund card to your
                                                        appointment.
                                                    </li>
                                                </ul>

                                                <h4
                                                    class="border-b pb-1 pt-2 font-bold uppercase tracking-wide text-slate-800"
                                                >
                                                    DEBT COLLECTION
                                                </h4>
                                                <ul
                                                    class="list-disc space-y-2 pl-5"
                                                >
                                                    <li>
                                                        If the account holder
                                                        defaults in all or any
                                                        of the financial
                                                        contract any dishonoured
                                                        cheques, fees,
                                                        collection costs, legal
                                                        costs whatsoever charged
                                                        on scale shall be paid
                                                        by the account holder on
                                                        demand.
                                                    </li>
                                                    <li>
                                                        If the account holder
                                                        defaults in all or any
                                                        of their obligations
                                                        under their financial
                                                        contract being a person
                                                        dies, commits an act of
                                                        bankruptcy or
                                                        receivership any
                                                        security given or monies
                                                        paid by the account
                                                        holder may be lawfully
                                                        recovered by Bright
                                                        Smiles Bunbury
                                                        Orthodontic Centre
                                                    </li>
                                                </ul>

                                                <h4
                                                    class="border-b pb-1 pt-2 font-bold uppercase tracking-wide text-slate-800"
                                                >
                                                    ADDITIONAL CHARGES
                                                </h4>
                                                <ul
                                                    class="list-disc space-y-2 pl-5"
                                                >
                                                    <li>
                                                        Additional charges may
                                                        be incurred for lost or
                                                        broken appliances,
                                                        extended treatment time
                                                        due to non-compliance,
                                                        or re-treatment made
                                                        necessary by the lack of
                                                        retainer wear.
                                                    </li>
                                                    <li>
                                                        At the end of and at
                                                        times during treatment
                                                        (especially before
                                                        surgery), records
                                                        (photos, x-rays & scan)
                                                        will need to be taken.
                                                        <strong
                                                            >Please note these
                                                            are not included in
                                                            the treatment
                                                            quotation.</strong
                                                        >
                                                    </li>
                                                </ul>
                                            </div>

                                            <!-- INFORMED CONSENT -->
                                            <div
                                                v-else-if="
                                                    consent.key ===
                                                    'informedConsent'
                                                "
                                                class="space-y-4"
                                            >
                                                <img
                                                    src="/images/BrightSmiles.png"
                                                    onerror="
                                                        this.onerror = null;
                                                        this.src =
                                                            'https://placehold.co/300x80/000000/ffffff?text=Bright+Smiles&font=Montserrat';
                                                    "
                                                    alt="Bright Smiles Orthodontics"
                                                    class="mb-6 h-10 object-contain"
                                                />
                                                <h4
                                                    class="border-b pb-1 text-base font-bold uppercase tracking-wide text-slate-800"
                                                >
                                                    BrightSmiles Bunbury
                                                    Orthodontic Centre —
                                                    Informed Consent Form
                                                </h4>

                                                <div
                                                    class="grid grid-cols-1 gap-4 md:grid-cols-2"
                                                >
                                                    <div>
                                                        <h5
                                                            class="font-bold text-slate-800"
                                                        >
                                                            Results and Length
                                                            of Treatment
                                                        </h5>
                                                        <p
                                                            class="text-xs leading-relaxed"
                                                        >
                                                            Our ability to
                                                            straighten your
                                                            teeth depends on
                                                            many factors
                                                            including keeping
                                                            regular
                                                            appointments,
                                                            maintaining good
                                                            oral hygiene, and
                                                            patient cooperation.
                                                            Please understand
                                                            that changes in the
                                                            original treatment
                                                            plan may be
                                                            necessary when
                                                            unforeseen things
                                                            occur and there may
                                                            be additional
                                                            expenses in these
                                                            circumstances. Our
                                                            goal is to achieve
                                                            an improvement and
                                                            give you the best
                                                            result we can within
                                                            your financial
                                                            means, in a
                                                            professionally
                                                            acceptable
                                                            timeframe.
                                                        </p>
                                                        <p
                                                            class="mt-1 text-xs leading-relaxed"
                                                        >
                                                            If patients decide
                                                            to stop or alter
                                                            their treatment
                                                            before it is
                                                            finished the risk of
                                                            complications is
                                                            higher and
                                                            compromises must be
                                                            accepted. Whilst we
                                                            recognise your right
                                                            to make decisions
                                                            during your
                                                            treatment, our
                                                            clinic is not liable
                                                            for any consequences
                                                            if you decide to
                                                            take matters into
                                                            your own hands.
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <h5
                                                            class="font-bold text-slate-800"
                                                        >
                                                            Relapse
                                                        </h5>
                                                        <p
                                                            class="text-xs leading-relaxed"
                                                        >
                                                            It is natural for
                                                            teeth move as we
                                                            age, however,
                                                            wearing retainers
                                                            will help your teeth
                                                            stay in position.
                                                            These need to be
                                                            worn ~24hrs/day for
                                                            the first 6-12
                                                            months. After this
                                                            time, may be able to
                                                            reduce this to
                                                            ~12hrs/day (night
                                                            time) if the teeth
                                                            have not moved and
                                                            there is no
                                                            tightness or
                                                            pressure felt after
                                                            the period of time
                                                            the retainer/s have
                                                            not be worn. If you
                                                            do not wear your
                                                            retainers enough,
                                                            you must accept that
                                                            the teeth may move
                                                            and if that
                                                            additional treatment
                                                            may be required to
                                                            restraighten them if
                                                            you decide to do
                                                            this.
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <h5
                                                            class="font-bold text-slate-800"
                                                        >
                                                            Decalcification and
                                                            Dental Caries
                                                        </h5>
                                                        <p
                                                            class="text-xs leading-relaxed"
                                                        >
                                                            Keeping your teeth
                                                            clean is vital
                                                            during treatment. If
                                                            cavities form or the
                                                            teeth are at risk of
                                                            damage, the
                                                            orthodontist may be
                                                            forced to stop
                                                            treatment
                                                            prematurely.
                                                            Therefore, it is
                                                            important that you
                                                            see your dentist
                                                            every 6 months
                                                            during your
                                                            orthodontic
                                                            treatment.
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <h5
                                                            class="font-bold text-slate-800"
                                                        >
                                                            Root Shortening
                                                        </h5>
                                                        <p
                                                            class="text-xs leading-relaxed"
                                                        >
                                                            The roots of teeth
                                                            become shorter
                                                            during orthodontic
                                                            treatment. The
                                                            amount is usually
                                                            less than 1mm per
                                                            year, but in rare
                                                            cases it may be a
                                                            lot more and cause
                                                            the teeth to be
                                                            become loose;
                                                            affecting the
                                                            longevity of the
                                                            teeth involved. As a
                                                            precaution, if your
                                                            teeth become very
                                                            loose during
                                                            treatment please let
                                                            us know immediately.
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <h5
                                                            class="font-bold text-slate-800"
                                                        >
                                                            Nerve Damage
                                                        </h5>
                                                        <p
                                                            class="text-xs leading-relaxed"
                                                        >
                                                            Orthodontic
                                                            treatment is safe
                                                            and does not cause
                                                            significant nerve
                                                            damage. Previous
                                                            trauma may, however,
                                                            worsen during
                                                            treatment and if
                                                            this occurs
                                                            additional forms of
                                                            treatment may be
                                                            required.
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <h5
                                                            class="font-bold text-slate-800"
                                                        >
                                                            Gum Disease
                                                        </h5>
                                                        <p
                                                            class="text-xs leading-relaxed"
                                                        >
                                                            Severe gum disease
                                                            or recession may
                                                            develop or worsen
                                                            during orthodontic
                                                            treatment due to
                                                            many factors, most
                                                            often due to
                                                            inadequate oral
                                                            hygiene. If you
                                                            already have
                                                            advanced gum disease
                                                            you must have your
                                                            general dentist or a
                                                            periodontist,
                                                            monitor this every
                                                            3-6 months because
                                                            if your gums become
                                                            too unhealthy, we
                                                            may have to stop or
                                                            pause your
                                                            treatment.
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <h5
                                                            class="font-bold text-slate-800"
                                                        >
                                                            Extractions and
                                                            Exposures
                                                        </h5>
                                                        <p
                                                            class="text-xs leading-relaxed"
                                                        >
                                                            Some cases will
                                                            require the removal
                                                            of teeth to provide
                                                            the space for
                                                            straightening. At
                                                            other times, a tooth
                                                            underneath the gum
                                                            may need to be
                                                            exposed and guided
                                                            into the mouth and
                                                            its correct
                                                            position. There are
                                                            additional risks
                                                            associated with each
                                                            of the above which
                                                            you should discuss
                                                            with your
                                                            orthodontist and
                                                            surgeon prior
                                                            treatment.
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <h5
                                                            class="font-bold text-slate-800"
                                                        >
                                                            Impacted, Ankylosed,
                                                            or Unerupted Teeth
                                                        </h5>
                                                        <p
                                                            class="text-xs leading-relaxed"
                                                        >
                                                            Impacted teeth are a
                                                            complex problem that
                                                            occurs for many
                                                            reasons and early
                                                            treatment is often
                                                            required to be
                                                            successful. We will
                                                            try our best with
                                                            such teeth, however,
                                                            not all teeth can be
                                                            saved or aligned as
                                                            some may be fused to
                                                            the bone and require
                                                            removal.
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <h5
                                                            class="font-bold text-slate-800"
                                                        >
                                                            Jaw Surgery
                                                        </h5>
                                                        <p
                                                            class="text-xs leading-relaxed"
                                                        >
                                                            Oral surgery may be
                                                            necessary to correct
                                                            severe crowding or
                                                            jaw issues. If this
                                                            is required, the
                                                            financial costs,
                                                            risks associated
                                                            with anaesthesia and
                                                            proper healing must
                                                            be considered prior
                                                            to treatment. You
                                                            should discuss these
                                                            with your Oral &
                                                            Maxillofacial
                                                            Surgeon prior to
                                                            making your decision
                                                            to start treatment.
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <h5
                                                            class="font-bold text-slate-800"
                                                        >
                                                            Existing
                                                            Restorations &
                                                            Compromised Teeth
                                                        </h5>
                                                        <p
                                                            class="text-xs leading-relaxed"
                                                        >
                                                            Weak or compromised
                                                            teeth such as those
                                                            with large fillings
                                                            will generally
                                                            continue to weaken
                                                            or break during
                                                            life. They may also
                                                            break down during
                                                            your orthodontic
                                                            treatment and this
                                                            is a risk that you
                                                            must accept if you
                                                            choose to proceed.
                                                            As such, fillings,
                                                            crowns, and even
                                                            root canals may also
                                                            be needed or require
                                                            replacing if changes
                                                            occur during
                                                            treatment.
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <h5
                                                            class="font-bold text-slate-800"
                                                        >
                                                            Additional
                                                            Procedures may be
                                                            needed & add costs
                                                        </h5>
                                                        <p
                                                            class="text-xs leading-relaxed"
                                                        >
                                                            Due to the wide
                                                            variation in the
                                                            number of teeth,
                                                            their size and
                                                            shape, etc.,
                                                            achievement of an
                                                            ideal result (for
                                                            example, complete
                                                            closure of a space)
                                                            may not be possible
                                                            for all patients. In
                                                            some cases, cosmetic
                                                            or other forms of
                                                            dental treatment
                                                            (e.g. filing down or
                                                            reshaping the teeth
                                                            with the drill or
                                                            cosmetic filling)
                                                            may be also be
                                                            required and
                                                            represent additional
                                                            costs not included
                                                            in the orthodontic
                                                            treatment fee
                                                            quoted.
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <h5
                                                            class="font-bold text-slate-800"
                                                        >
                                                            Jaw Pain, Clicking,
                                                            and Other Problems
                                                        </h5>
                                                        <p
                                                            class="text-xs leading-relaxed"
                                                        >
                                                            Jaw problems such as
                                                            clicking, or pain
                                                            are generally
                                                            unrelated to tooth
                                                            movement, however,
                                                            if you do experience
                                                            this or it worsens
                                                            at the same time as
                                                            your treatment, you
                                                            should contact us as
                                                            we may need to refer
                                                            you to a dental jaw
                                                            joint specialist. In
                                                            rare circumstances
                                                            surgery may be
                                                            involved to treat
                                                            such problems and if
                                                            so this will
                                                            increase the cost of
                                                            treatment.
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <h5
                                                            class="font-bold text-slate-800"
                                                        >
                                                            General Health
                                                            Problems or
                                                            Allergies
                                                        </h5>
                                                        <p
                                                            class="text-xs leading-relaxed"
                                                        >
                                                            General health
                                                            problems or
                                                            allergies can affect
                                                            orthodontic
                                                            treatment and as
                                                            such you should keep
                                                            your orthodontist
                                                            informed of all the
                                                            healthcare providers
                                                            you see, medical
                                                            health issues, and
                                                            the medications that
                                                            you may take. If you
                                                            think you have or
                                                            develop medical
                                                            concerns regarding
                                                            your treatment it is
                                                            your responsibility
                                                            to have your doctor
                                                            send an official
                                                            letter to us
                                                            expressing these
                                                            concerns before we
                                                            can act on them
                                                            officially.
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <h5
                                                            class="font-bold text-slate-800"
                                                        >
                                                            SMOKING & TOBACCO
                                                            USE
                                                        </h5>
                                                        <p
                                                            class="text-xs leading-relaxed"
                                                        >
                                                            Smoking has been
                                                            shown to compromise
                                                            health of the bone,
                                                            teeth, and gums. As
                                                            such, we do not
                                                            recommended
                                                            proceeding with
                                                            treatment if you
                                                            plan to smoke
                                                            excessively or
                                                            consistently during
                                                            treatment. If you do
                                                            you are at a much
                                                            higher risk of
                                                            complications and
                                                            must carefully
                                                            consider the
                                                            possibility of a
                                                            compromised result.
                                                        </p>
                                                    </div>
                                                </div>

                                                <p
                                                    class="pt-1 text-xs leading-relaxed"
                                                >
                                                    If any of the complications
                                                    mentioned above do occur, a
                                                    referral may be necessary to
                                                    your family dentist or
                                                    another dental or medical
                                                    specialist for further
                                                    treatment. Please note that
                                                    the fees for these services
                                                    are not included in the cost
                                                    for orthodontic treatment.
                                                </p>

                                                <p
                                                    class="text-xs font-semibold leading-relaxed text-red-600"
                                                >
                                                    Please understand that no
                                                    treatment will be 100%
                                                    effective, nor can any
                                                    predict exactly what will
                                                    happen in the future. We are
                                                    committed to our goal of
                                                    achieving our best for you,
                                                    however, if for any reason
                                                    treatment is stopped, please
                                                    understand that the fee is
                                                    non-refundable as most of
                                                    the cost is associated with
                                                    diagnosis, planning, and
                                                    fabrication, and insertion
                                                    of the appliances.
                                                </p>

                                                <div
                                                    class="mt-2 space-y-3 border-t pt-3"
                                                >
                                                    <h5
                                                        class="font-bold text-slate-800"
                                                    >
                                                        CONSENT TO UNDERGO
                                                        TREATMENT
                                                    </h5>
                                                    <p
                                                        class="text-xs leading-relaxed"
                                                    >
                                                        I fully understand the
                                                        risks associated with
                                                        and hereby consent to
                                                        the undertaking of
                                                        orthodontic treatment,
                                                        it's associated
                                                        procedures, the making
                                                        of diagnostic records,
                                                        including photos,
                                                        x-rays, and dental scans
                                                        before, during and at
                                                        its completion, by the
                                                        doctor(s) and staff
                                                        involved.
                                                    </p>

                                                    <h5
                                                        class="font-bold text-slate-800"
                                                    >
                                                        RELEASE OF PATIENT
                                                        INFORMATION
                                                    </h5>
                                                    <p
                                                        class="text-xs leading-relaxed"
                                                    >
                                                        I hereby authorise the
                                                        doctor/s to provide
                                                        other health care
                                                        providers with my/the
                                                        patient's health
                                                        information as deemed
                                                        appropriate.
                                                    </p>

                                                    <h5
                                                        class="font-bold text-slate-800"
                                                    >
                                                        MEDIA RELEASE
                                                    </h5>
                                                    <p
                                                        class="text-xs leading-relaxed"
                                                    >
                                                        Showcasing before and
                                                        after photos and videos
                                                        taken during your visits
                                                        helps to educate our
                                                        online followers and
                                                        those who want to see
                                                        the quality and results
                                                        of our treatment. As
                                                        such, it would mean the
                                                        world to us if you would
                                                        let us use such records
                                                        for this purpose.
                                                    </p>
                                                    <p
                                                        class="text-xs leading-relaxed"
                                                    >
                                                        I hereby give my
                                                        permission for the use
                                                        of orthodontic records,
                                                        including photographs or
                                                        videos made at my
                                                        appointments to be used
                                                        by the clinic and
                                                        doctor/s for purpose
                                                        above and in
                                                        professional
                                                        consultations, research,
                                                        education, or
                                                        publication in
                                                        professional journals.
                                                    </p>

                                                    <h5
                                                        class="font-bold text-slate-800"
                                                    >
                                                        KEEPING YOUR INFORMATION
                                                        UP-TO-DATE
                                                    </h5>
                                                    <p
                                                        class="text-xs italic leading-relaxed"
                                                    >
                                                        *Please note that it is
                                                        your responsibility to
                                                        update our practice
                                                        whenever the information
                                                        you have provided to us
                                                        changes. This is not
                                                        limited to, although
                                                        especially relates to
                                                        your healthcare
                                                        providers and
                                                        financial/billing
                                                        details.*
                                                    </p>
                                                </div>
                                            </div>
                                        </div>

                                        <p
                                            class="mb-4 text-sm font-bold text-slate-800"
                                        >
                                            I HAVE READ AND UNDERSTOOD THE
                                            INFORMATION ABOVE & AGREE.
                                        </p>
                                        <div class="flex w-1/2 justify-between">
                                            <div class="flex justify-between">
                                                <p class="mr-2">
                                                    Patient's First Name:
                                                </p>
                                                <p>{{ formData.firstName }}</p>
                                            </div>
                                            <div class="flex justify-between">
                                                <p class="mr-2">
                                                    Patient's Last Name:
                                                </p>
                                                <p>{{ formData.lastName }}</p>
                                            </div>
                                        </div>

                                        <div
                                            class="grid grid-cols-1 gap-5 rounded-xl border border-slate-200 bg-slate-50 p-6 md:grid-cols-2"
                                        >
                                            <div class="grid-cols-5">
                                                <label
                                                    class="mb-1 block text-sm font-semibold text-slate-700"
                                                    >Patient / Guardian
                                                    Signature (Must be 18 years
                                                    old)
                                                    <span class="text-red-500"
                                                        >*</span
                                                    ></label
                                                >
                                                <div
                                                    :id="
                                                        'field-consent_' +
                                                        consent.key
                                                    "
                                                    tabindex="-1"
                                                    class="outline-none"
                                                >
                                                    <Vue3Signature
                                                        :ref="
                                                            (el) =>
                                                                setConsentSigRef(
                                                                    el,
                                                                    consent.key,
                                                                )
                                                        "
                                                        :sigOption="options"
                                                        :w="'600px'"
                                                        :h="'400px'"
                                                        :class="{
                                                            'rounded-lg border border-red-500':
                                                                errors[
                                                                    'consent_' +
                                                                        consent.key
                                                                ],
                                                        }"
                                                    />
                                                    <span
                                                        v-if="
                                                            errors[
                                                                'consent_' +
                                                                    consent.key
                                                            ]
                                                        "
                                                        class="mt-1 block text-xs font-semibold text-red-500"
                                                        >{{
                                                            errors[
                                                                'consent_' +
                                                                    consent.key
                                                            ]
                                                        }}</span
                                                    >
                                                    <div class="buttons mt-2">
                                                        <button
                                                            type="button"
                                                            class="mr-2 rounded-full bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] px-4 py-2 font-bold text-white transition-all hover:scale-105 hover:shadow-md"
                                                            @click.prevent="
                                                                clearConsentSig(
                                                                    consent.key,
                                                                )
                                                            "
                                                        >
                                                            Clear
                                                        </button>
                                                        <button
                                                            type="button"
                                                            class="rounded-full bg-gradient-to-r from-[#0E84D8] to-[#1FA8F0] px-4 py-2 font-bold text-white transition-all hover:scale-105 hover:shadow-md"
                                                            @click.prevent="
                                                                undoConsentSig(
                                                                    consent.key,
                                                                )
                                                            "
                                                        >
                                                            Undo
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                            <div
                                                class="ml-12 grid-cols-1 justify-end self-center"
                                            >
                                                <label
                                                    class="mb-1 block text-sm font-semibold text-slate-700"
                                                    >Date signed</label
                                                >
                                                <span>{{ today }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div
                                class="flex items-center justify-between border-t border-slate-100 pt-6"
                            >
                                <button
                                    type="button"
                                    @click="prevStep"
                                    class="btn-secondary"
                                >
                                    Back
                                </button>
                                <button
                                    type="button"
                                    @click="submitForm"
                                    class="btn-primary flex items-center gap-2"
                                    :disabled="isSubmitting"
                                >
                                    <span v-if="!isSubmitting"
                                        >Submit Application</span
                                    >
                                    <span v-else>Submitting...</span>
                                </button>
                            </div>
                        </div>
                    </transition>
                </form>
            </div>
        </transition>
    </div>
    <OrthodonticAIFormBot
        :formData="formData"
        @set-step="(step) => currentStep = step"
        @submit-form="submitForm"
    />
</template>

<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import axios from 'axios';
import { ref, reactive, nextTick } from 'vue';
import Vue3Signature from 'vue3-signature';
import OrthodonticAIFormBot from './OrthodonticAIFormBot.vue';

const signature = ref<InstanceType<typeof Vue3Signature> | null>(null);

const consentSignatures = ref<
    Record<string, InstanceType<typeof Vue3Signature> | null>
>({});

const options = reactive({
    penColor: 'rgb(0, 0, 0)',
    backgroundColor: 'rgb(255, 255, 255)',
});

const errors = ref<Record<string, string>>({});

const clear = () => {
    if (signature.value) {
        signature.value.clear();
    }

    formData.dental.signature = null;
};

const undo = () => {
    if (signature.value) {
        signature.value.undo();
    }
};

const setConsentSigRef = (el: any, key: string) => {
    if (el) {
        consentSignatures.value[key] = el;
    }
};

const clearConsentSig = (key: string) => {
    const sig = consentSignatures.value[key];

    if (sig) {
        sig.clear();
    }
};

const undoConsentSig = (key: string) => {
    const sig = consentSignatures.value[key];

    if (sig) {
        sig.undo();
    }
};

const currentStep = ref(1);
const isSubmitting = ref(false);
const isSuccess = ref(false);

const stepNames = [
    'Patient Details',
    'Medical History',
    'Dental History',
    'Photos & X-rays',
    'Consent Forms',
];

const medicalConditionsConfig = [
    {
        id: 'heartProblems',
        label: 'History of Heart Problems or Heart Surgery',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    {
        id: 'bloodPressure',
        label: 'Blood Pressure problems',
        extraType: 'select',
        extraLabel: 'Type:',
        options: [
            'High blood pressure under control with medications',
            'High blood pressure NOT under control',
            'Low blood pressure under control with medications',
            'Low blood pressure NOT under control',
        ],
    },
    {
        id: 'excessiveBruising',
        label: 'Excessive Bruising or Bleeding',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    {
        id: 'anaemia',
        label: 'Anaemia',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    {
        id: 'hepatitis',
        label: 'Hepatitis, Jaundice, or Liver Disease',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    {
        id: 'kidneyDisease',
        label: 'Kidney Disease',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    { id: 'diabetes', label: 'Diabetes', extraType: 'diabetes' },
    {
        id: 'boneDisorders',
        label: 'Bone Disorders (including Osteoporosis)',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    {
        id: 'jointSwelling',
        label: 'Joint swelling or pain (including Arthritis)',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    {
        id: 'epilepsy',
        label: 'Epilepsy / Seizures / Fainting / Dizziness',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    {
        id: 'thyroid',
        label: 'Thyroid Problems (including Goitre)',
        extraType: 'select',
        extraLabel: 'Type:',
        options: [
            'Hyper/over-active thyroid',
            'Hypo/under-active thyroid',
            'Other',
        ],
    },
    {
        id: 'tuberculosis',
        label: 'Tuberculosis / Asthma / Bronchitis / Lung Conditions',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    {
        id: 'anxiety',
        label: 'Anxiety / Depression',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    {
        id: 'cancer',
        label: 'Cancer or malignancy of any kind',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    {
        id: 'chemotherapy',
        label: 'Chemotherapy / Radiation therapy',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    {
        id: 'transplantedOrgan',
        label: 'Transplanted organ / bone marrow / stem cells',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    {
        id: 'sleepApnoea',
        label: 'Sleep Apnoea / Snoring / Breathing Issues',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    { id: 'speechProblems', label: 'Speech problems', extraType: 'speech' },
    {
        id: 'tonsilsRemoved',
        label: 'Tonsils Removed',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    {
        id: 'adenoidsRemoved',
        label: 'Adenoids Removed',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    {
        id: 'nasalObstruction',
        label: 'Nasal Obstruction',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    {
        id: 'earaches',
        label: 'Earaches',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
];

const dentalQuestions: Record<string, any> = {
    significantInjuries: {
        label: 'Significant injuries to the face, mouth, or teeth?',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    thumbSucking: {
        label: 'Thumb-sucking, finger or tongue habit?',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    grindTeeth: {
        label: 'Grind teeth/sore jaw/clench?',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    frequentBlisters: {
        label: 'Frequent blisters/canker sores?',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    extensiveDecay: {
        label: 'Extensive decay',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    previousExtractions: {
        label: 'Previous dental extractions',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    difficultySwallowing: {
        label: 'Difficulty swallowing or chewing',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    painClicking: {
        label: 'Pain or clicking of jaw',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    wisdomTeeth: {
        label: 'Are any of the inside wisdom teeth hot, cold, or highly loose/sensitive?',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
    },
    seeDentist: {
        label: 'Does the patient see a General Dentist regularly (eg, at least once a year)?',
        extraType: 'date',
        extraLabel: 'Approximate date of your last visit:',
        alwaysShowExtra: true,
    },
    xrays6Months: {
        label: 'Have there X-rays been taken within the last 6 months?',
    },
    seenOrthodontist: {
        label: 'Has the patient seen an Orthodontist before?',
        extraType: 'text',
        extraLabel: 'Please provide more details:',
        extraSubLabel:
            '(Who, When, Were you happy with the Status or Treatment given?)',
    },
};

const photoFields = {
    frontal: 'Frontal face (lips relaxed/mouth closed)',
    smile: 'Smile face',
    side: 'Side View of Right side of face',
    teethFront: 'Teeth biting together from Front',
    teethRight: 'Teeth biting together from Right side',
    teethLeft: 'Teeth biting together from Left side',
    teethUpper: 'Upper teeth',
    teethLower: 'Lower teeth',
    xray1: 'X-ray 1 (Panorex/opg)',
    xray2: 'X-ray 2 (Side view of head/ceplametric)',
    referral: 'Picture of your referral (if you have one)',
};

const consentSections = [
    { title: 'FINANCIAL CONSENT FORM', key: 'financialConsent1' },
    { title: 'INFORMED CONSENT FORM', key: 'informedConsent' },
    { title: 'FINANCIAL CONSENT', key: 'financialConsent2' },
    { title: 'APPOINTMENT POLICY', key: 'appointmentPolicy' },
];

const today = new Date().toISOString().split('T')[0];

const formData: any = reactive({
    // Step 1
    patientStatus: '',
    firstName: '',
    lastName: '',
    sex: '',
    dob: '',
    financiallyResponsible: 'Yes',
    familialStatus: '',
    mobileNumber: '',
    email: '',
    mailingAddress: { line1: '', line2: '', suburb: '', postCode: '' },
    generalDentist: '',
    insurance: { company: '', hospitalCover: '', orthoCover: '' },
    primaryParty: {
        relationship: '',
        firstName: '',
        lastName: '',
        mobile: '',
        secondaryPhone: '',
        email: '',
        address: { line1: '', line2: '', suburb: '', postCode: '' },
    },
    secondaryParty: {
        relationship: '',
        firstName: '',
        lastName: '',
        mobile: '',
        secondaryPhone: '',
        sameAsPrimary: 'Yes',
        email: '',
        address: { line1: '', line2: '', suburb: '', postCode: '' },
        releaseInfo: 'No',
    },

    // Step 2
    medicalHistory: {
        heartProblems: { checked: false, details: '' },
        bloodPressure: { checked: false, type: '' },
        excessiveBruising: { checked: false, details: '' },
        anaemia: { checked: false, details: '' },
        hepatitis: { checked: false, details: '' },
        kidneyDisease: { checked: false, details: '' },
        diabetes: { checked: false, type: '', status: '' },
        boneDisorders: { checked: false, details: '' },
        jointSwelling: { checked: false, details: '' },
        epilepsy: { checked: false, details: '' },
        thyroid: { checked: false, type: '', details: '' },
        tuberculosis: { checked: false, details: '' },
        anxiety: { checked: false, details: '' },
        cancer: { checked: false, details: '' },
        chemotherapy: { checked: false, details: '' },
        transplantedOrgan: { checked: false, details: '' },
        sleepApnoea: { checked: false, details: '' },
        speechProblems: { checked: false, therapyHistory: '' },
        tonsilsRemoved: { checked: false, details: '' },
        adenoidsRemoved: { checked: false, details: '' },
        nasalObstruction: { checked: false, details: '' },
        earaches: { checked: false, details: '' },
    },
    allergies: '',
    medications: '',

    // Step 3
    dental: {
        significantInjuries: 'No',
        significantInjuriesDetails: '',
        thumbSucking: 'No',
        thumbSuckingDetails: '',
        grindTeeth: 'No',
        grindTeethDetails: '',
        frequentBlisters: 'No',
        frequentBlistersDetails: '',
        extensiveDecay: 'No',
        extensiveDecayDetails: '',
        previousExtractions: 'No',
        previousExtractionsDetails: '',
        difficultySwallowing: 'No',
        difficultySwallowingDetails: '',
        painClicking: 'No',
        painClickingDetails: '',
        wisdomTeeth: 'No',
        wisdomTeethDetails: '',
        seeDentist: 'No',
        lastDentistVisit: '',
        xrays6Months: 'No',
        seenOrthodontist: 'No',
        seenOrthodontistDetails: '',
        signature: null,
        date: today,
    },

    // Step 4
    addPhotos: 'No',
    photos: {},
    additionalNotes: '',

    // Step 5
    consents: {
        financialConsent1: { signature: null, date: today },
        informedConsent: { signature: null, date: today },
        financialConsent2: { signature: null, date: today },
        appointmentPolicy: { signature: null, date: today },
    },
});

const handleFileUpload = (
    event: HTMLInputElement,
    fieldKey: string | number,
) => {
    const file = event.files?.[0];

    if (file) {
        const reader = new FileReader();
        reader.onload = (e) => {
            formData.photos[fieldKey] = e.target?.result as string;
        };
        reader.readAsDataURL(file);
    }
};

// Smooth scrolls to and focuses the first field in the `errors` list
const focusAndScrollToError = async () => {
    await nextTick();
    const firstErrorKey = Object.keys(errors.value)[0];

    if (!firstErrorKey) {
        return;
    }

    // Convert dot notation (e.g. 'primaryParty.firstName') into ID format ('field-primaryParty_firstName')
    const sanitizedKey = firstErrorKey.replace(/\./g, '_');
    const targetEl = document.getElementById(`field-${sanitizedKey}`);

    if (targetEl) {
        targetEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
        targetEl.focus({ preventScroll: true });
    } else {
        const fallbackEl = document.querySelector(
            '.border-red-500, .text-red-500',
        ) as HTMLElement;

        if (fallbackEl) {
            fallbackEl.scrollIntoView({ behavior: 'smooth', block: 'center' });

            if (
                'focus' in fallbackEl &&
                typeof fallbackEl.focus === 'function'
            ) {
                fallbackEl.focus({ preventScroll: true });
            }
        }
    }
};

const validateStep1 = () => {
    errors.value = {};
    let isValid = true;

    if (!formData.firstName || formData.firstName.trim() === '') {
        errors.value.firstName = 'First Name is required.';
        isValid = false;
    } else if (formData.firstName.length > 255) {
        errors.value.firstName = 'Must not exceed 255 characters.';
        isValid = false;
    }

    if (!formData.lastName || formData.lastName.trim() === '') {
        errors.value.lastName = 'Last Name is required.';
        isValid = false;
    } else if (formData.lastName.length > 255) {
        errors.value.lastName = 'Must not exceed 255 characters.';
        isValid = false;
    }

    if (!formData.sex) {
        errors.value.sex = 'Sex is required.';
        isValid = false;
    }

    if (!formData.dob) {
        errors.value.dob = 'Birthdate is required.';
        isValid = false;
    }

    if (!formData.mobileNumber || formData.mobileNumber.trim() === '') {
        errors.value.mobileNumber = 'Mobile Number is required.';
        isValid = false;
    } else if (formData.mobileNumber.length > 20) {
        errors.value.mobileNumber = 'Must not exceed 20 characters.';
        isValid = false;
    }

    if (formData.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(formData.email)) {
        errors.value.email = 'Must be a valid email address.';
        isValid = false;
    }

    if (formData.financiallyResponsible === 'Yes') {
        if (
            !formData.mailingAddress.line1 ||
            formData.mailingAddress.line1.trim() === ''
        ) {
            errors.value['mailingAddress.line1'] =
                'Address Line 1 is required.';
            isValid = false;
        }

        if (
            !formData.mailingAddress.suburb ||
            formData.mailingAddress.suburb.trim() === ''
        ) {
            errors.value['mailingAddress.suburb'] = 'Suburb is required.';
            isValid = false;
        }

        if (
            !formData.mailingAddress.postCode ||
            formData.mailingAddress.postCode.trim() === ''
        ) {
            errors.value['mailingAddress.postCode'] = 'Post Code is required.';
            isValid = false;
        }
    } else {
        if (!formData.familialStatus) {
            errors.value.familialStatus = 'Familial Status is required.';
            isValid = false;
        }

        if (
            !formData.primaryParty.firstName ||
            formData.primaryParty.firstName.trim() === ''
        ) {
            errors.value['primaryParty.firstName'] = 'First Name is required.';
            isValid = false;
        }

        if (
            !formData.primaryParty.lastName ||
            formData.primaryParty.lastName.trim() === ''
        ) {
            errors.value['primaryParty.lastName'] = 'Last Name is required.';
            isValid = false;
        }

        if (
            !formData.primaryParty.mobile ||
            formData.primaryParty.mobile.trim() === ''
        ) {
            errors.value['primaryParty.mobile'] = 'Mobile Phone is required.';
            isValid = false;
        }

        if (
            !formData.primaryParty.email ||
            formData.primaryParty.email.trim() === ''
        ) {
            errors.value['primaryParty.email'] = 'Email Address is required.';
            isValid = false;
        } else if (
            !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(formData.primaryParty.email)
        ) {
            errors.value['primaryParty.email'] =
                'Must be a valid email address.';
            isValid = false;
        }
    }

    return isValid;
};

const validateStep3 = () => {
    errors.value = {};
    let isValid = true;

    if (!signature.value || signature.value.isEmpty()) {
        errors.value.signature = 'Signature is required.';
        isValid = false;
    }

    return isValid;
};

const nextStep = async () => {
    if (currentStep.value === 1) {
        if (!validateStep1()) {
            await focusAndScrollToError();

            return;
        }
    }

    if (currentStep.value === 3) {
        if (!validateStep3()) {
            await focusAndScrollToError();

            return;
        }

        if (signature.value && !signature.value.isEmpty()) {
            formData.dental.signature = signature.value.save('image/png');
        }
    }

    if (currentStep.value < 5) {
        currentStep.value++;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
};

const prevStep = () => {
    if (currentStep.value > 1) {
        currentStep.value--;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
};

const submitForm = async () => {
    isSubmitting.value = true;
    errors.value = {};

    let isValid = true;
    consentSections.forEach((consent) => {
        const sigRef = consentSignatures.value[consent.key];

        if (sigRef && !sigRef.isEmpty()) {
            formData.consents[consent.key].signature = sigRef.save('image/png');
        } else {
            formData.consents[consent.key].signature = null;
            errors.value[`consent_${consent.key}`] =
                'Signature is required for this section.';
            isValid = false;
        }
    });

    if (!isValid) {
        isSubmitting.value = false;
        await focusAndScrollToError();

        return;
    }

    axios
        .post('/api/submit-form', formData)
        .then(() => {
            isSubmitting.value = false;
            isSuccess.value = true;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        })
        .catch(async (error) => {
            isSubmitting.value = false;
            console.error('Submission errors:', error.response?.data || error);

            if (error.response && error.response.status === 422) {
                const backendErrors = error.response.data.errors;

                for (const key in backendErrors) {
                    errors.value[key] = backendErrors[key][0];
                }

                const step1Keys = [
                    'firstName',
                    'lastName',
                    'sex',
                    'dob',
                    'mobileNumber',
                    'email',
                    'mailingAddress.line1',
                    'mailingAddress.suburb',
                    'mailingAddress.postCode',
                    'familialStatus',
                    'primaryParty.firstName',
                    'primaryParty.lastName',
                    'primaryParty.mobile',
                    'primaryParty.email',
                ];

                if (step1Keys.some((key) => errors.value[key])) {
                    currentStep.value = 1;
                }

                await focusAndScrollToError();
            } else {
                alert(
                    'An unexpected error occurred while saving your application.',
                );
            }
        });
};

const getInitialFormData = () => ({
    patientStatus: '',
    firstName: '',
    lastName: '',
    sex: '',
    dob: '',
    financiallyResponsible: 'Yes',
    familialStatus: '',
    mobileNumber: '',
    email: '',
    mailingAddress: { line1: '', line2: '', suburb: '', postCode: '' },
    generalDentist: '',
    insurance: { company: '', hospitalCover: '', orthoCover: '' },
    primaryParty: {
        relationship: '',
        firstName: '',
        lastName: '',
        mobile: '',
        secondaryPhone: '',
        email: '',
        address: { line1: '', line2: '', suburb: '', postCode: '' },
    },
    secondaryParty: {
        relationship: '',
        firstName: '',
        lastName: '',
        mobile: '',
        secondaryPhone: '',
        sameAsPrimary: 'Yes',
        email: '',
        address: { line1: '', line2: '', suburb: '', postCode: '' },
        releaseInfo: 'No',
    },
    medicalHistory: {
        heartProblems: { checked: false, details: '' },
        bloodPressure: { checked: false, type: '' },
        excessiveBruising: { checked: false, details: '' },
        anaemia: { checked: false, details: '' },
        hepatitis: { checked: false, details: '' },
        kidneyDisease: { checked: false, details: '' },
        diabetes: { checked: false, type: '', status: '' },
        boneDisorders: { checked: false, details: '' },
        jointSwelling: { checked: false, details: '' },
        epilepsy: { checked: false, details: '' },
        thyroid: { checked: false, type: '', details: '' },
        tuberculosis: { checked: false, details: '' },
        anxiety: { checked: false, details: '' },
        cancer: { checked: false, details: '' },
        chemotherapy: { checked: false, details: '' },
        transplantedOrgan: { checked: false, details: '' },
        sleepApnoea: { checked: false, details: '' },
        speechProblems: { checked: false, therapyHistory: '' },
        tonsilsRemoved: { checked: false, details: '' },
        adenoidsRemoved: { checked: false, details: '' },
        nasalObstruction: { checked: false, details: '' },
        earaches: { checked: false, details: '' },
    },
    allergies: '',
    medications: '',
    dental: {
        significantInjuries: 'No',
        significantInjuriesDetails: '',
        thumbSucking: 'No',
        thumbSuckingDetails: '',
        grindTeeth: 'No',
        grindTeethDetails: '',
        frequentBlisters: 'No',
        frequentBlistersDetails: '',
        extensiveDecay: 'No',
        extensiveDecayDetails: '',
        previousExtractions: 'No',
        previousExtractionsDetails: '',
        difficultySwallowing: 'No',
        difficultySwallowingDetails: '',
        painClicking: 'No',
        painClickingDetails: '',
        wisdomTeeth: 'No',
        wisdomTeethDetails: '',
        seeDentist: 'No',
        lastDentistVisit: '',
        xrays6Months: 'No',
        seenOrthodontist: 'No',
        seenOrthodontistDetails: '',
        signature: null,
        date: today,
    },
    addPhotos: 'No',
    photos: {},
    additionalNotes: '',
    consents: {
        financialConsent1: { signature: null, date: today },
        informedConsent: { signature: null, date: today },
        financialConsent2: { signature: null, date: today },
        appointmentPolicy: { signature: null, date: today },
    },
});

const resetForm = () => {
    // 1. Reset all reactive form fields back to original defaults
    Object.assign(formData, getInitialFormData());

    // 2. Clear main signature canvas
    clear();

    // 3. Clear all consent signature canvases
    Object.keys(consentSignatures.value).forEach((key) => {
        clearConsentSig(key);
    });

    // 4. Reset errors and form control states
    errors.value = {};
    currentStep.value = 1;
    currentStep.value = 1;
    isSubmitting.value = false;
    isSuccess.value = false;
};
</script>

<style scoped>
.v-input {
    width: 100%;
    padding: 0.75rem 1rem;
    border: 1px solid #cbd5e1;
    border-radius: 0.5rem;
    background-color: #ffffff;
    transition: all 0.2s ease;
    outline: none;
}
.v-input:focus {
    border-color: #0ea5e9;
    box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.2);
}

.custom-check {
    accent-color: #0ea5e9;
    width: 1.15rem;
    height: 1.15rem;
    cursor: pointer;
    flex-shrink: 0;
}

.btn-primary {
    background-color: #0ea5e9;
    color: white;
    padding: 0.75rem 2rem;
    border-radius: 0.75rem;
    font-weight: bold;
    box-shadow: 0 4px 6px -1px rgba(14, 165, 233, 0.3);
    transition: all 0.2s;
}
.btn-primary:hover {
    background-color: #0284c7;
    transform: translateY(-1px);
}
.btn-secondary {
    color: #475569;
    padding: 0.75rem 1.5rem;
    font-weight: 500;
    transition: all 0.2s;
}
.btn-secondary:hover {
    color: #0f172a;
}

.fade-slide-enter-active,
.fade-slide-leave-active {
    transition: all 0.3s ease;
}
.fade-slide-enter-from,
.fade-slide-leave-to {
    opacity: 0;
    transform: translateY(-10px);
}
</style>
