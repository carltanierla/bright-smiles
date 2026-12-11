<template>
    <Head title="Home" />
    <div
        class="snap-container overflow-x-hidden bg-white font-sans text-slate-800 antialiased selection:bg-[#0E84D8] selection:text-white"
    >
        <!-- Top Scroll Progress Indicator -->
        <div
            class="fixed left-0 top-0 z-[60] h-1 bg-gradient-to-r from-[#0E84D8] via-[#1FA8F0] to-[#58C8F4] transition-transform duration-150 ease-out"
            :style="{
                width: '100%',
                transform: `scaleX(${scrollProgress})`,
                transformOrigin: 'left',
            }"
        ></div>

        <!-- Navigation -->
        <nav
            :class="[
                'fixed z-50 w-full transition-all duration-500',
                isScrolled
                    ? 'bg-white/95 shadow-md shadow-slate-900/5 backdrop-blur-lg'
                    : 'bg-white/85 shadow-sm backdrop-blur-md',
            ]"
        >
            <div class="mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
                <div
                    :class="[
                        'flex items-center justify-between transition-all duration-500',
                        isScrolled ? 'h-20' : 'h-24',
                    ]"
                >
                    <a
                        href="#"
                        @click.prevent="scrollToSection('#')"
                        class="flex items-center gap-2 transition-opacity hover:opacity-80"
                    >
                        <img
                            src="/images/BrightSmiles.png"
                            onerror="
                                this.onerror = null;
                                this.src =
                                    'https://placehold.co/400x120/ffffff/0E84D8?text=Bright+Smiles+Orthodontics&font=Montserrat';
                            "
                            alt="Bright Smiles Orthodontics"
                            :class="[
                                'w-auto object-contain transition-all duration-500',
                                isScrolled ? 'h-14' : 'h-16',
                            ]"
                        />
                    </a>
                    <div class="hidden items-center space-x-8 md:flex">
                        <a
                            href="#"
                            @click.prevent="scrollToSection('#')"
                            class="text-sm font-semibold text-slate-600 transition-colors duration-300 hover:text-[#0E84D8]"
                            >Home</a
                        >
                        <a
                            href="#about"
                            @click.prevent="scrollToSection('#about')"
                            class="text-sm font-semibold text-slate-600 transition-colors duration-300 hover:text-[#0E84D8]"
                            >Dr Ben</a
                        >
                        <a
                            href="#conditions"
                            @click.prevent="scrollToSection('#conditions')"
                            class="text-sm font-semibold text-slate-600 transition-colors duration-300 hover:text-[#0E84D8]"
                            >Results</a
                        >
                        <a
                            href="#technology"
                            @click.prevent="scrollToSection('#technology')"
                            class="text-sm font-semibold text-slate-600 transition-colors duration-300 hover:text-[#0E84D8]"
                            >Technology</a
                        >
                        <a
                            href="#locations"
                            @click.prevent="scrollToSection('#locations')"
                            class="text-sm font-semibold text-slate-600 transition-colors duration-300 hover:text-[#0E84D8]"
                            >Locations</a
                        >
                        <Link
                            href="/onlineform"
                            class="rounded-full bg-[#0E84D8] px-8 py-3.5 text-sm font-semibold text-white shadow-md shadow-[#0E84D8]/20 transition-all duration-300 hover:-translate-y-0.5 hover:bg-[#1FA8F0] hover:shadow-lg hover:shadow-[#1FA8F0]/30"
                        >
                            Book Online
                        </Link>
                    </div>
                    <div class="flex items-center md:hidden">
                        <button
                            @click="toggleMenu"
                            class="p-2 text-[#0E84D8] transition-colors focus:outline-none"
                        >
                            <i
                                :class="
                                    isMobileMenuOpen
                                        ? 'fa-solid fa-xmark text-3xl'
                                        : 'fa-solid fa-bars text-3xl'
                                "
                            ></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Mobile Menu -->
            <div
                :class="[
                    'absolute w-full origin-top flex-col bg-white px-6 py-6 shadow-2xl transition-all duration-300 md:hidden',
                    isMobileMenuOpen
                        ? 'scale-y-100 opacity-100'
                        : 'pointer-events-none scale-y-0 opacity-0',
                ]"
            >
                <a
                    @click.prevent="handleMobileNav('#about')"
                    href="#about"
                    class="block rounded-xl px-4 py-4 font-semibold text-slate-600 hover:bg-[#F3F5F7] hover:text-[#0E84D8]"
                    >Meet Dr Ben</a
                >
                <a
                    @click.prevent="handleMobileNav('#conditions')"
                    href="#conditions"
                    class="block rounded-xl px-4 py-4 font-semibold text-slate-600 hover:bg-[#F3F5F7] hover:text-[#0E84D8]"
                    >Transformations</a
                >
                <a
                    @click.prevent="handleMobileNav('#technology')"
                    href="#technology"
                    class="block rounded-xl px-4 py-4 font-semibold text-slate-600 hover:bg-[#F3F5F7] hover:text-[#0E84D8]"
                    >Technology</a
                >
                <a
                    @click.prevent="handleMobileNav('#locations')"
                    href="#locations"
                    class="block rounded-xl px-4 py-4 font-semibold text-slate-600 hover:bg-[#F3F5F7] hover:text-[#0E84D8]"
                    >Locations</a
                >
                <a
                    @click.prevent="handleMobileNav('#faq')"
                    href="#faq"
                    class="block rounded-xl px-4 py-4 font-semibold text-slate-600 hover:bg-[#F3F5F7] hover:text-[#0E84D8]"
                    >FAQ</a
                >
                <Link
                    href="/onlineform"
                    @click="toggleMenu"
                    class="mt-6 block rounded-full bg-[#0E84D8] py-4 text-center text-sm font-semibold text-white shadow-md"
                    >Start Your Journey
                </Link>
            </div>
        </nav>

        <!-- Hero Section -->
        <section
            class="snap-section lg:pt-25 relative overflow-hidden bg-gradient-to-br from-[#F3F5F7] via-[#FFFFFF] to-[#1FA8F0]/15 pb-28 pt-36 lg:pb-40"
        >
            <div
                class="pointer-events-none absolute -right-32 -top-32 h-[600px] w-[600px] rounded-full bg-gradient-to-br from-[#58C8F4]/20 to-[#1FA8F0]/10 blur-[100px] will-change-transform"
                :style="{ transform: `translate3d(0, ${scrollY * 0.18}px, 0)` }"
            ></div>
            <div
                class="pointer-events-none absolute -left-32 top-40 h-[500px] w-[500px] rounded-full bg-gradient-to-tr from-[#0E84D8]/15 to-[#58C8F4]/15 blur-[90px] will-change-transform"
                :style="{ transform: `translate3d(0, ${scrollY * -0.12}px, 0)` }"
            ></div>
            <div
                class="pointer-events-none absolute bottom-10 left-1/3 h-[400px] w-[400px] rounded-full bg-[#1FA8F0]/10 blur-[90px] will-change-transform"
                :style="{ transform: `translate3d(0, ${scrollY * 0.1}px, 0)` }"
            ></div>

            <div class="relative z-10 mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
                <div class="grid items-center gap-16 lg:grid-cols-12 lg:gap-12">
                    <div
                        class="lg:col-span-8"
                        data-aos="fade-up"
                        data-aos-duration="1100"
                    >
                        <div
                            class="mb-4 inline-flex items-center gap-5 rounded-full border border-[#0E84D8]/20 bg-[#0E84D8]/5 px-4 py-2 text-sm font-semibold text-[#0E84D8] shadow-sm backdrop-blur-md"
                        >
                            <i class="fa-solid fa-star text-[#1FA8F0]"></i>
                            Clean, modern and confident care.
                        </div>
                        <h1
                            class="mb-8 text-5xl font-bold leading-tight text-slate-800 sm:text-6xl lg:text-6xl"
                        >
                            Welcome<br />
                            <span class="text-[#0E84D8]"
                                >TO THE NEXT BIG THING</span
                            ><br />
                            in Smile Design!
                        </h1>
                        <p
                            class="mb-5 text-xs font-medium leading-relaxed text-slate-600 sm:text-lg"
                        >
                            <span class="font-bold"
                                >And welcome to 'Bright Smiles'!</span
                            ><br /><br />
                            Our Smile Design team consists of highly trained
                            dental, orthodontic, and image consultants whose
                            goal is to fix your smile so that you can look and
                            feel your best!<br />
                            <br />
                            Right here in Bunbury, we know life can get busy, so
                            we make taking care of your smile easy and
                            convenient. We love what we do, and our enthusiastic
                            team is passionate about helping you to love your
                            teeth because at Bright Smiles...
                        </p>
                        <div>
                            <h1
                                class="mb-8 text-5xl font-bold leading-tight text-slate-800 sm:text-6xl lg:text-6xl"
                            >
                                <span class="text-[#0E84D8]"
                                    >Your Smile makes Us Smile!</span
                                >
                            </h1>
                        </div>
                        <div
                            class="flex max-w-md flex-col gap-4 sm:max-w-none sm:flex-row"
                        >
                            <Link
                                href="/onlineform"
                                class="flex w-full items-center justify-center gap-3 rounded-full bg-[#0E84D8] px-8 py-4 text-center text-sm font-bold text-white shadow-xl shadow-[#0E84D8]/20 transition-all duration-300 hover:-translate-y-1 hover:bg-[#1FA8F0] hover:shadow-2xl hover:shadow-[#1FA8F0]/30 sm:w-auto"
                            >
                                Book Your Consultation
                                <i class="fa-solid fa-arrow-right text-sm"></i>
                            </Link>
                            <a
                                @click="togglePhonePopup"
                                class="flex w-full cursor-pointer items-center justify-center gap-3 rounded-full border border-[#0E84D8]/30 bg-[#0E84D8]/5 px-8 py-4 text-center text-sm font-semibold text-[#0E84D8] backdrop-blur-md transition-all duration-300 hover:-translate-y-1 hover:bg-[#0E84D8]/10 sm:w-auto"
                            >
                                <i class="fa-solid fa-phone"></i> Call us
                            </a>
                        </div>
                    </div>

                    <div
                        class="relative flex items-end justify-center will-change-transform lg:col-span-4"
                        :style="{
                            transform: `translate3d(0, ${Math.min(scrollY * 0.08, 45)}px, 0)`,
                        }"
                        data-aos="fade-up"
                        data-aos-duration="1100"
                        data-aos-delay="150"
                    >
                        <div
                            class="absolute -inset-3 z-0 rounded-full bg-gradient-to-tr from-[#0E84D8]/15 to-[#58C8F4]/15 blur-[70px]"
                        ></div>

                        <div
                            class="group relative z-10 flex h-[600px] w-full items-end justify-center lg:h-[500px]"
                        >
                            <div
                                class="relative inline-block h-full w-auto origin-bottom scale-125 transition-transform duration-700 ease-out group-hover:scale-[1.38]"
                            >
                                <img
                                    src="/images/hero.png"
                                    alt="Confident Patient with a Bright Smile"
                                    class="relative z-10 h-full w-auto object-contain object-bottom drop-shadow-2xl"
                                />

                                <div
                                    class="absolute left-[50%] top-[40%] z-20 h-6 w-16 -translate-x-1/2 -translate-y-1/2 animate-pulse rounded-[50%] bg-white/70 mix-blend-overlay blur-md"
                                ></div>

                                <i
                                    class="fa-solid fa-sparkles absolute left-[56%] top-[31%] z-20 -translate-x-1/2 -translate-y-1/2 animate-pulse text-xl text-white opacity-0 drop-shadow-[0_0_10px_rgba(255,255,255,1)] transition-opacity duration-700 group-hover:opacity-100"
                                ></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Stats Section -->
        <section class="snap-section relative z-20 -mt-12 bg-transparent px-6 sm:px-8">
            <div
                class="mx-auto max-w-7xl rounded-3xl bg-white p-8 shadow-xl shadow-slate-200/50 lg:p-12"
                data-aos="fade-up"
                data-aos-duration="900"
            >
                <div
                    class="grid grid-cols-2 gap-8 divide-y divide-slate-100 text-center md:grid-cols-4 md:gap-4 md:divide-x md:divide-y-0"
                >
                    <div
                        v-for="(stat, index) in stats"
                        :key="index"
                        class="pt-4 md:pt-0"
                        data-aos="fade-up"
                        :data-aos-delay="index * 120"
                    >
                        <p
                            class="mb-2 text-4xl font-bold text-[#1FA8F0] lg:text-5xl"
                        >
                            {{ stat.number }}
                        </p>
                        <p class="text-sm font-semibold text-slate-500">
                            {{ stat.label }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Why Choose Us -->
        <section
            class="snap-section relative overflow-hidden bg-[radial-gradient(ellipse_at_bottom_center,_var(--tw-gradient-stops))] from-[#58C8F4] via-[#1FA8F0] to-[#0E84D8] py-24 lg:py-32"
        >
            <div
                class="absolute left-1/4 top-1/4 h-1 w-1 rounded-full bg-white opacity-60"
            ></div>
            <div
                class="absolute right-1/4 top-1/3 h-1.5 w-1.5 rounded-full bg-[#F3F5F7] opacity-80 blur-[1px]"
            ></div>
            <div
                class="absolute bottom-1/3 left-1/3 h-2 w-2 rounded-full bg-[#58C8F4] opacity-50 blur-[2px]"
            ></div>
            <div
                class="absolute bottom-1/4 right-1/3 h-1 w-1 rounded-full bg-white opacity-40"
            ></div>

            <div class="relative z-10 mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
                <div class="mb-12 text-center" data-aos="fade-up">
                    <h2
                        class="mb-4 text-sm font-bold uppercase tracking-wider text-[#58C8F4]"
                    >
                        The Bright Smiles Difference
                    </h2>
                    <h3 class="text-4xl font-bold text-white lg:text-5xl">
                        Why Families Choose Us
                    </h3>
                </div>

                <div
                    class="mb-16 flex justify-center"
                    data-aos="zoom-out-up"
                    data-aos-duration="1100"
                >
                    <img
                        src="/images/family.png"
                        alt="Happy family smiling"
                        class="w-full max-w-5xl rounded-[2.5rem] object-cover shadow-2xl shadow-black/30 transition-transform duration-700 hover:scale-[1.015]"
                    />
                </div>

                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="(reason, index) in reasons"
                        :key="index"
                        class="group flex flex-col justify-between rounded-2xl bg-white p-6 shadow-md transition-all duration-500 ease-out hover:-translate-y-2 hover:shadow-xl hover:shadow-black/20"
                        data-aos="fade-up"
                        :data-aos-delay="index * 100"
                    >
                        <div>
                            <div
                                class="mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-[#F3F5F7] text-xl text-[#0E84D8] transition-colors duration-300 group-hover:bg-[#0E84D8] group-hover:text-white"
                            >
                                <i class="fa-solid fa-tooth"></i>
                            </div>
                            <h4 class="mb-2 text-lg font-bold text-slate-800">
                                {{ reason.title }}
                            </h4>
                            <p
                                class="text-sm font-medium leading-relaxed text-slate-500"
                            >
                                {{ reason.desc }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- About Section -->
        <section id="about" class="snap-section bg-[#F3F5F7] py-24 lg:py-32">
            <div class="max-w-8xl mx-auto px-10 sm:px-8 lg:px-12">
                <div class="grid items-center gap-10 lg:grid-cols-12 lg:gap-12">
                    <div class="lg:col-span-1"></div>
                    <div
                        class="lg:col-span-5"
                        data-aos="fade-right"
                        data-aos-duration="1100"
                    >
                        <div
                            class="group relative aspect-square w-full overflow-hidden rounded-[2rem] bg-white shadow-xl sm:aspect-auto sm:h-[700px] lg:h-[800px]"
                        >
                            <transition name="fade" mode="out-in">
                                <img
                                    :key="currentAboutIndex"
                                    :src="aboutImages[currentAboutIndex].src"
                                    @error="
                                        (
                                            $event.target as HTMLImageElement
                                        ).src =
                                            aboutImages[
                                                currentAboutIndex
                                            ].fallback
                                    "
                                    :alt="aboutImages[currentAboutIndex].alt"
                                    class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-105"
                                />
                            </transition>
                            <div
                                class="absolute bottom-6 left-6 z-10 flex gap-2 rounded-full bg-white/90 px-4 py-3 shadow-lg backdrop-blur-md"
                            >
                                <span
                                    v-for="(_, index) in aboutImages"
                                    :key="index"
                                    :class="[
                                        'h-2.5 rounded-full transition-all duration-300',
                                        currentAboutIndex === index
                                            ? 'w-8 bg-[#0E84D8]'
                                            : 'w-2.5 bg-slate-300',
                                    ]"
                                ></span>
                            </div>
                        </div>
                    </div>

                    <div
                        class="lg:col-span-5"
                        data-aos="fade-left"
                        data-aos-duration="1100"
                    >
                        <h2
                            class="mb-3 text-sm font-bold uppercase tracking-wider text-[#1FA8F0]"
                        >
                            Your Professional Smile Designer
                        </h2>
                        <h3
                            class="mb-6 text-4xl font-bold leading-tight text-slate-800 lg:text-5xl"
                        >
                            Dr. Benjamin Tai
                        </h3>

                        <p
                            class="mb-8 text-lg font-medium leading-relaxed text-slate-600"
                        >
                            People don't just invest in clinical alignment; they
                            trust the practitioner behind the artistry. Dr. Tai
                            combines meticulous biomedical detail with decades
                            of specialized clinical training to deliver an
                            approachable, world-class orthodontic experience.
                        </p>

                        <div class="mb-6 grid gap-3 sm:grid-cols-2">
                            <div
                                class="flex items-start gap-4 rounded-2xl bg-white p-5 shadow-sm transition-transform duration-300 hover:-translate-y-1"
                            >
                                <div
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#F3F5F7] text-[#0E84D8]"
                                >
                                    <i class="fa-solid fa-ribbon text-lg"></i>
                                </div>
                                <div>
                                    <h5
                                        class="mb-1 text-base font-bold text-slate-800"
                                    >
                                        Elite Accreditation
                                    </h5>
                                    <p
                                        class="text-sm font-medium text-slate-500"
                                    >
                                        Award-winning Specialist Orthodontist
                                    </p>
                                </div>
                            </div>
                            <div
                                class="flex items-start gap-4 rounded-2xl bg-white p-5 shadow-sm transition-transform duration-300 hover:-translate-y-1"
                            >
                                <div
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#F3F5F7] text-[#0E84D8]"
                                >
                                    <i
                                        class="fa-solid fa-graduation-cap text-lg"
                                    ></i>
                                </div>
                                <div>
                                    <h5
                                        class="mb-1 text-base font-bold text-slate-800"
                                    >
                                        Academic Eminence
                                    </h5>
                                    <p
                                        class="text-sm font-medium text-slate-500"
                                    >
                                        Doctor of Clinical Dentistry, UWA
                                    </p>
                                </div>
                            </div>
                            <div
                                class="flex items-start gap-4 rounded-2xl bg-white p-5 shadow-sm transition-transform duration-300 hover:-translate-y-1"
                            >
                                <div
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#F3F5F7] text-[#0E84D8]"
                                >
                                    <i
                                        class="fa-solid fa-wand-magic-sparkles mt-0.5 text-lg"
                                    ></i>
                                </div>
                                <div>
                                    <h5
                                        class="mb-1 text-base font-bold text-slate-800"
                                    >
                                        Digital Mapping Master
                                    </h5>
                                    <p
                                        class="text-sm font-medium text-slate-500"
                                    >
                                        Advanced Digital Smile Design Expert &
                                        Innovator
                                    </p>
                                </div>
                            </div>
                            <div
                                class="flex items-start gap-4 rounded-2xl bg-white p-5 shadow-sm transition-transform duration-300 hover:-translate-y-1"
                            >
                                <div
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#F3F5F7] text-[#0E84D8]"
                                >
                                    <i
                                        class="fa-solid fa-gem mt-0.5 text-lg"
                                    ></i>
                                </div>
                                <div>
                                    <h5
                                        class="mb-1 text-base font-bold text-slate-800"
                                    >
                                        Proven Outcomes
                                    </h5>
                                    <p
                                        class="text-sm font-medium text-slate-500"
                                    >
                                        Thousands of complex smiles curated
                                        across Australia
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div
                            class="rounded-2xl bg-[#0E84D8] p-8 text-white shadow-lg"
                        >
                            <p
                                class="text-lg font-medium italic leading-relaxed"
                            >
                                "Orthodontics is the architecture of
                                self-esteem. We don't just reposition teeth; we
                                design the structural foundation for your
                                lifelong confidence."
                            </p>
                        </div>
                    </div>
                    <div class="lg:col-span-2"></div>
                </div>
            </div>
        </section>

        <!-- Conditions Section -->
        <section
            id="conditions"
            class="snap-section overflow-hidden bg-[#0E84D8] py-24 lg:py-32"
        >
            <div class="mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
                <div
                    class="mb-16 flex flex-col items-start justify-between gap-8 md:flex-row md:items-end"
                    data-aos="fade-up"
                >
                    <div class="max-w-2xl">
                        <h2
                            class="mb-3 text-sm font-bold uppercase tracking-wider text-[#58C8F4]"
                        >
                            Clinical Education
                        </h2>
                        <h3
                            class="text-4xl font-bold leading-tight text-white lg:text-5xl"
                        >
                            Understanding Common<br />Orthodontic Conditions
                        </h3>
                    </div>
                    <div class="flex gap-4">
                        <button
                            @click="prevCondition"
                            class="flex h-14 w-14 items-center justify-center rounded-full bg-white/10 text-white transition-all duration-300 hover:bg-white hover:text-[#0E84D8]"
                            aria-label="Previous Condition"
                        >
                            <i class="fa-solid fa-arrow-left"></i>
                        </button>
                        <button
                            @click="nextCondition"
                            class="flex h-14 w-14 items-center justify-center rounded-full bg-white/10 text-white transition-all duration-300 hover:bg-white hover:text-[#0E84D8]"
                            aria-label="Next Condition"
                        >
                            <i class="fa-solid fa-arrow-right"></i>
                        </button>
                    </div>
                </div>

                <div
                    class="relative overflow-hidden rounded-[2.5rem] bg-white shadow-2xl"
                    data-aos="fade-up"
                    data-aos-delay="150"
                >
                    <transition name="fade" mode="out-in">
                        <div
                            :key="activeCondition.id"
                            class="grid items-stretch lg:grid-cols-12"
                        >
                            <div
                                class="group relative flex h-72 sm:h-[400px] lg:col-span-6 lg:h-[550px]"
                            >
                                <img
                                    :src="activeCondition.image"
                                    onerror="
                                        this.onerror = null;
                                        this.src =
                                            'https://images.unsplash.com/photo-1588776814546-1ffcf47267a5?auto=format&fit=crop&w=800&q=80';
                                    "
                                    class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-105"
                                    :alt="`Clinical diagram illustrating ${activeCondition.name}`"
                                />
                                <div
                                    class="absolute inset-0 bg-gradient-to-t from-slate-900/40 to-transparent"
                                ></div>
                            </div>

                            <div
                                class="flex flex-col justify-center p-10 sm:p-14 lg:col-span-6"
                            >
                                <div
                                    class="mb-4 inline-flex rounded-full bg-[#F3F5F7] px-4 py-2"
                                >
                                    <span
                                        class="text-xs font-bold uppercase tracking-wider text-[#1FA8F0]"
                                        >Condition Profile</span
                                    >
                                </div>
                                <h4
                                    class="mb-4 text-3xl font-bold text-slate-800 sm:text-4xl"
                                >
                                    {{ activeCondition.name }}
                                </h4>
                                <p
                                    class="mb-8 text-lg font-medium leading-relaxed text-slate-600"
                                >
                                    {{ activeCondition.description }}
                                </p>

                                <div class="mb-10 rounded-2xl bg-[#F3F5F7] p-6">
                                    <p
                                        class="mb-3 text-sm font-bold text-slate-800"
                                    >
                                        Potential Clinical Impacts:
                                    </p>
                                    <ul
                                        class="space-y-2 text-sm font-medium text-slate-600"
                                    >
                                        <li
                                            v-for="(
                                                impact, idx
                                            ) in activeCondition.impacts"
                                            :key="idx"
                                            class="flex items-start gap-3"
                                        >
                                            <i
                                                class="fa-solid fa-circle-check mt-1 text-[#1FA8F0]"
                                            ></i>
                                            {{ impact }}
                                        </li>
                                    </ul>
                                </div>

                                <div>
                                    <a
                                        href="#booking"
                                        @click.prevent="
                                            scrollToSection('#booking')
                                        "
                                        class="group inline-flex items-center gap-3 text-sm font-bold text-[#0E84D8] transition-colors duration-300 hover:text-[#1FA8F0]"
                                    >
                                        Schedule an Assessment
                                        <i
                                            class="fa-solid fa-arrow-right transition-transform group-hover:translate-x-1"
                                        ></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </transition>
                </div>
            </div>
        </section>

        <!-- Technology Section -->
        <section id="technology" class="snap-section bg-white py-24 lg:py-32">
            <div class="mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
                <div
                    class="mx-auto mb-20 max-w-2xl text-center"
                    data-aos="fade-up"
                >
                    <h2
                        class="mb-3 text-sm font-bold uppercase tracking-wider text-[#1FA8F0]"
                    >
                        Precision & Comfort
                    </h2>
                    <h3 class="text-4xl font-bold text-slate-800 lg:text-5xl">
                        Advanced 3D Smile Technology
                    </h3>
                </div>

                <div class="flex flex-wrap justify-center gap-8">
                    <div
                        v-for="(tech, index) in technologies"
                        :key="index"
                        class="group w-full max-w-sm rounded-3xl bg-[#F3F5F7] p-6 text-center transition-all duration-500 ease-out hover:-translate-y-2 hover:bg-white hover:shadow-xl hover:shadow-[#0E84D8]/10 sm:w-[calc(50%-1rem)] lg:w-[calc(33.333%-1.35rem)]"
                        data-aos="fade-up"
                        :data-aos-delay="index * 100"
                    >
                        <div
                            class="mb-6 overflow-hidden rounded-2xl shadow-sm transition-transform duration-500 group-hover:scale-105"
                        >
                            <img
                                :src="tech.image"
                                :alt="tech.title"
                                class="h-auto w-full object-cover"
                            />
                        </div>
                        <h4 class="mb-3 text-xl font-bold text-slate-800">
                            {{ tech.title }}
                        </h4>
                        <p
                            class="text-sm font-medium leading-relaxed text-slate-500"
                        >
                            {{ tech.desc }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Journey Section -->
        <section class="snap-section relative overflow-hidden bg-[#F3F5F7] py-24 lg:py-32">
            <div
                class="pointer-events-none absolute inset-x-0 top-0 h-[60%] w-full overflow-hidden"
            >
                <svg
                    class="h-full w-full"
                    viewBox="0 0 1440 400"
                    fill="none"
                    preserveAspectRatio="none"
                >
                    <path
                        d="M0,0 H1440 V260 C1080,380 360,180 0,320 Z"
                        fill="url(#journey-gradient)"
                    />
                    <defs>
                        <linearGradient
                            id="journey-gradient"
                            x1="0%"
                            y1="0%"
                            x2="100%"
                            y2="100%"
                        >
                            <stop offset="0%" stop-color="#0A4D80" />
                            <stop offset="50%" stop-color="#0E84D8" />
                            <stop offset="100%" stop-color="#062C4E" />
                        </linearGradient>
                    </defs>
                </svg>
            </div>

            <div class="relative z-10 mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
                <div
                    class="mx-auto mb-20 max-w-2xl text-center"
                    data-aos="fade-up"
                >
                    <h2
                        class="mb-3 text-sm font-bold uppercase tracking-wider text-[#58C8F4]"
                    >
                        The Process
                    </h2>
                    <h3 class="text-4xl font-bold text-white drop-shadow-sm">
                        Your Journey to a Perfect Smile
                    </h3>
                </div>

                <div class="relative mx-auto max-w-5xl">
                    <div
                        class="absolute left-0 top-10 z-0 hidden h-1 w-full bg-white/20 md:block"
                    ></div>

                    <div
                        class="relative z-10 grid gap-12 md:grid-cols-4 md:gap-8"
                    >
                        <div
                            v-for="(step, index) in journeySteps"
                            :key="index"
                            class="group rounded-2xl bg-white p-6 text-center shadow-lg transition-all duration-500 ease-out hover:-translate-y-2 hover:shadow-xl"
                            data-aos="fade-up"
                            :data-aos-delay="index * 150"
                        >
                            <div
                                class="mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-full bg-gradient-to-tr from-[#0A4D80] to-[#1FA8F0] text-2xl font-bold text-white shadow-lg shadow-[#0E84D8]/30 transition-transform duration-500 group-hover:scale-110"
                            >
                                {{ index + 1 }}
                            </div>
                            <h4 class="mb-3 text-lg font-bold text-slate-800">
                                {{ step.title }}
                            </h4>
                            <p
                                class="mx-auto max-w-xs text-sm font-medium leading-relaxed text-slate-500"
                            >
                                {{ step.desc }}
                            </p>
                        </div>
                    </div>

                    <!-- CTA Button to Registration Form -->
                    <div
                        class="mt-14 flex justify-center"
                        data-aos="fade-up"
                        data-aos-delay="200"
                    >
                        <a
                            href="#booking"
                            @click.prevent="scrollToSection('#booking')"
                            class="group inline-flex items-center justify-center gap-3 rounded-full bg-[#006BB6] px-8 py-4 text-sm sm:text-base font-bold text-white shadow-[0_12px_28px_rgba(0,107,182,0.28)] transition-all duration-300 hover:-translate-y-0.5 hover:bg-[#0E84D8] hover:shadow-[0_16px_34px_rgba(14,132,216,0.36)]"
                        >
                            <span>Start my free online consult</span>
                            <i
                                class="fa-solid fa-arrow-right text-sm transition-transform duration-300 group-hover:translate-x-1"
                            ></i>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- Testimonials / Patient Endorsements Section -->
        <section
            id="testimonials"
            class="snap-section overflow-hidden bg-white py-24 lg:py-32"
        >
            <div
                class="mx-auto max-w-7xl px-6 sm:px-8 lg:px-12"
                data-aos="fade-up"
            >
                <div class="mx-auto mb-14 max-w-2xl text-center">
                    <i
                        class="fa-solid fa-quote-left mb-5 text-5xl text-[#58C8F4]/30"
                    ></i>
                    <h3 class="text-4xl font-bold text-slate-800">
                        Patient Endorsements
                    </h3>
                </div>

                <!-- Google Reviews Badge Banner -->
                <div class="mx-auto max-w-5xl mb-16" data-aos="fade-up" data-aos-delay="100">
                    <div class="relative overflow-hidden rounded-[2.5rem] border border-slate-100 bg-[#FAFBFD] p-8 md:p-10 shadow-sm transition-all duration-300 hover:shadow-md">
                        <div class="flex flex-col items-center justify-between gap-8 md:flex-row md:gap-12">
                            <!-- Left: Score & Stars -->
                            <div class="flex items-center gap-6 shrink-0">
                                <span class="text-6xl md:text-7xl font-bold tracking-tight text-[#0B2545]">4.4</span>
                                <div class="flex flex-col justify-center">
                                    <div class="flex items-center gap-1 mb-1 text-lg text-[#F5A623]">
                                        <i class="fa-solid fa-star"></i>
                                        <i class="fa-solid fa-star"></i>
                                        <i class="fa-solid fa-star"></i>
                                        <i class="fa-solid fa-star"></i>
                                        <div class="relative inline-block text-slate-200">
                                            <i class="fa-solid fa-star"></i>
                                            <div class="absolute inset-0 overflow-hidden w-[40%] text-[#F5A623]">
                                                <i class="fa-solid fa-star"></i>
                                            </div>
                                        </div>
                                    </div>
                                    <span class="text-xs font-semibold text-slate-500 whitespace-nowrap">from 131 Google reviews</span>
                                </div>
                            </div>

                            <!-- Center: Content -->
                            <div class="flex-1 text-center md:text-left">
                                <h4 class="text-2xl md:text-[26px] font-extrabold leading-snug text-[#0B2545] mb-2">
                                    Rated by Bunbury families <span class="text-[#0E84D8]">on Google.</span>
                                </h4>
                                <p class="text-sm md:text-base font-medium text-slate-500 max-w-xl">
                                    Read what patients say about Dr Tai and the team in their own words, on Google.
                                </p>
                            </div>

                            <!-- Right: Action Button -->
                            <div class="shrink-0 w-full md:w-auto">
                                <a
                                    href="https://www.google.com/maps/place/Bright+Smiles+Orthodontics/@-33.3268996,115.6381115,914m/data=!3m2!1e3!4b1!4m6!3m5!1s0x2a2e1d38b3e90a4f:0x8fcf9d3732921702!8m2!3d-33.3268996!4d115.6381115!16s%2Fg%2F1pwfv99dw?entry=ttu&g_ep=EgoyMDI2MTIwNy4wIKXMDSoASAFQAw%3D%3D"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="flex items-center justify-center gap-3 rounded-full border border-slate-200 bg-white px-7 py-3.5 text-sm font-bold text-[#0B2545] shadow-sm transition-all duration-300 hover:border-[#0E84D8] hover:bg-[#F3F9FD] hover:shadow-md hover:-translate-y-0.5 w-full md:w-auto"
                                >
                                    <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
                                        <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
                                        <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z" fill="#FBBC05"/>
                                        <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z" fill="#EA4335"/>
                                    </svg>
                                    <span>Read our Google reviews</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Carousel / Testimonials Slider -->
                <div class="relative mx-auto max-w-4xl px-4">
                    <div
                        class="relative flex h-80 items-center justify-center sm:h-64 md:h-52"
                    >
                        <div
                            v-for="(testimonial, index) in testimonials"
                            :key="index"
                            v-show="currentIndex === index"
                            class="absolute inset-x-0 text-center transition-all duration-700"
                        >
                            <p
                                class="mx-auto mb-8 max-w-3xl text-xl font-medium italic leading-relaxed text-slate-700 sm:text-2xl"
                            >
                                "{{ testimonial.quote }}"
                            </p>
                            <div class="flex items-center justify-center gap-3">
                                <span
                                    class="text-base font-bold text-slate-800"
                                    >{{ testimonial.name }}</span
                                >
                                <span
                                    class="h-1.5 w-1.5 rounded-full bg-[#0E84D8]"
                                ></span>
                                <span
                                    class="text-sm font-bold text-[#1FA8F0]"
                                    >{{ testimonial.treatment }}</span
                                >
                            </div>
                        </div>
                    </div>

                    <div class="mt-16 flex justify-center gap-3">
                        <button
                            v-for="(_, index) in testimonials"
                            :key="index"
                            @click="setSlide(index)"
                            :class="[
                                'h-3 w-3 rounded-full transition-all duration-300 focus:outline-none',
                                currentIndex === index
                                    ? 'w-8 bg-[#0E84D8]'
                                    : 'bg-slate-200 hover:bg-[#1FA8F0]',
                            ]"
                            :aria-label="`Maps to slide ${index + 1}`"
                        ></button>
                    </div>
                </div>
            </div>
        </section>

        <!-- Experience / Mascot Section -->
        <section
            id="experience"
            class="snap-section aurora-container relative overflow-hidden bg-[#0A4D80] py-24 lg:py-32"
        >
            <div class="aurora-wave-1"></div>
            <div class="aurora-wave-2"></div>
            <div class="aurora-wave-3"></div>

            <div
                class="pointer-events-none absolute inset-0 z-10 opacity-30"
            ></div>

            <div class="relative z-20 mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
                <div class="mb-16 grid items-center gap-12 lg:grid-cols-12">
                    <div class="lg:col-span-6" data-aos="fade-right">
                        <h2
                            class="mb-3 text-sm font-bold uppercase tracking-wider text-[#58C8F4]"
                        >
                            Warm & Welcoming
                        </h2>
                        <h3
                            class="mb-6 text-4xl font-bold leading-tight text-white lg:text-5xl"
                        >
                            The Practice Experience
                        </h3>
                        <p
                            class="text-lg font-medium leading-relaxed text-white/90"
                        >
                            We welcome patients into premium spaces optimized
                            for tranquility, comfort, and clinical excellence.
                            And keep an eye out for our therapy puppy dog
                            <strong class="font-bold text-white">Bailey</strong
                            >, our friendly clinic mascot, who brings extra
                            warmth and playfulness to the Bright Smiles
                            experience!
                        </p>
                    </div>

                    <div
                        class="flex items-center justify-center lg:col-span-6"
                        data-aos="fade-left"
                    >
                        <img
                            src="/images/bailey/bailey.png"
                            alt="Bailey the Mascot"
                            class="max-h-[700px] w-auto object-contain drop-shadow-[0_20px_50px_rgba(0,0,0,0.4)] transition-transform duration-700 hover:scale-105"
                        />
                    </div>
                </div>

                <div class="mb-20 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <div
                        class="group relative h-80 overflow-hidden rounded-xl bg-white shadow-xl"
                        data-aos="fade-up"
                        data-aos-delay="0"
                    >
                        <img
                            src="/images/consultation/consul1.jpg"
                            onerror="
                                this.onerror = null;
                                this.src =
                                    'https://images.unsplash.com/photo-1629909615184-74f495363b67?auto=format&fit=crop&w=800&q=80';
                            "
                            alt="Consultation Suites"
                            class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-110"
                        />
                        <div
                            class="absolute inset-0 bg-gradient-to-t from-slate-900/60 to-transparent"
                        ></div>
                        <p
                            class="absolute bottom-6 left-6 text-lg font-bold text-white"
                        >
                            Consultation Area
                        </p>
                    </div>
                    <div
                        class="group relative h-80 overflow-hidden rounded-xl bg-white shadow-xl"
                        data-aos="fade-up"
                        data-aos-delay="120"
                    >
                        <img
                            src="/images/kids_area/waiting1.png"
                            onerror="
                                this.onerror = null;
                                this.src =
                                    'https://images.unsplash.com/photo-1519340333755-56e9c1d04579?auto=format&fit=crop&w=800&q=80';
                            "
                            alt="Kids Area"
                            class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-110"
                        />
                        <div
                            class="absolute inset-0 bg-gradient-to-t from-slate-900/60 to-transparent"
                        ></div>
                        <p
                            class="absolute bottom-6 left-6 text-lg font-bold text-white"
                        >
                            Kid-Friendly Zones
                        </p>
                    </div>
                    <div
                        class="group relative h-80 overflow-hidden rounded-xl bg-white shadow-xl sm:col-span-2 lg:col-span-1"
                        data-aos="fade-up"
                        data-aos-delay="240"
                    >
                        <img
                            src="/images/reception/rec2.jpg"
                            onerror="
                                this.onerror = null;
                                this.src =
                                    'https://images.unsplash.com/photo-1596541223130-5d564415f914?auto=format&fit=crop&w=800&q=80';
                            "
                            alt="Reception Area"
                            class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-110"
                        />
                        <div
                            class="absolute inset-0 bg-gradient-to-t from-slate-900/60 to-transparent"
                        ></div>
                        <p
                            class="absolute bottom-6 left-6 text-lg font-bold text-white"
                        >
                            Reception & Lounge
                        </p>
                    </div>
                </div>

                <div class="border-t border-white/20 pt-16">
                    <div class="mb-10 text-center" data-aos="fade-up">
                        <h2
                            class="mb-3 text-sm font-bold uppercase tracking-wider text-[#58C8F4]"
                        >
                            Meet the Star
                        </h2>
                        <h3 class="text-3xl font-bold text-white sm:text-4xl">
                            Adventures with Bailey
                        </h3>
                    </div>

                    <div
                        class="relative h-[500px] overflow-hidden rounded-[2.5rem] bg-slate-900 shadow-[0_20px_50px_rgba(0,0,0,0.5)] sm:h-[600px] lg:h-[700px]"
                    >
                        <div
                            class="animate-mosaic-pan absolute inset-0 grid h-full w-full grid-cols-2 grid-rows-6 gap-2 p-2 md:grid-cols-4 md:grid-rows-3"
                        >
                            <div
                                class="group relative col-span-2 row-span-2 overflow-hidden rounded-2xl bg-white/5"
                                data-aos="zoom-in"
                                data-aos-delay="0"
                            >
                                <img
                                    src="/images/bailey/bailey7.jpeg"
                                    alt="Bailey 1"
                                    class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-110"
                                />
                                <div
                                    class="absolute inset-0 bg-[#0E84D8]/0 transition-colors duration-500 group-hover:bg-[#0E84D8]/20"
                                ></div>
                            </div>

                            <div
                                class="group relative col-span-1 row-span-1 overflow-hidden rounded-2xl bg-white/5"
                                data-aos="zoom-in"
                                data-aos-delay="100"
                            >
                                <img
                                    src="/images/bailey/bailey2.jpeg"
                                    alt="Bailey 2"
                                    class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-110"
                                />
                                <div
                                    class="absolute inset-0 bg-[#0E84D8]/0 transition-colors duration-500 group-hover:bg-[#0E84D8]/20"
                                ></div>
                            </div>

                            <div
                                class="group relative col-span-1 row-span-1 overflow-hidden rounded-2xl bg-white/5"
                                data-aos="zoom-in"
                                data-aos-delay="200"
                            >
                                <img
                                    src="/images/bailey/bailey3.jpeg"
                                    alt="Bailey 3"
                                    class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-110"
                                />
                                <div
                                    class="absolute inset-0 bg-[#0E84D8]/0 transition-colors duration-500 group-hover:bg-[#0E84D8]/20"
                                ></div>
                            </div>

                            <div
                                class="group relative col-span-1 row-span-1 overflow-hidden rounded-2xl bg-white/5"
                                data-aos="zoom-in"
                                data-aos-delay="300"
                            >
                                <img
                                    src="/images/bailey/bailey9.jpeg"
                                    alt="Bailey 4"
                                    class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-110"
                                />
                                <div
                                    class="absolute inset-0 bg-[#0E84D8]/0 transition-colors duration-500 group-hover:bg-[#0E84D8]/20"
                                ></div>
                            </div>

                            <div
                                class="group relative col-span-1 row-span-1 overflow-hidden rounded-2xl bg-white/5"
                                data-aos="zoom-in"
                                data-aos-delay="400"
                            >
                                <img
                                    src="/images/bailey/bailey1.jpeg"
                                    alt="Bailey 5"
                                    class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-110"
                                />
                                <div
                                    class="absolute inset-0 bg-[#0E84D8]/0 transition-colors duration-500 group-hover:bg-[#0E84D8]/20"
                                ></div>
                            </div>

                            <div
                                class="group relative col-span-2 row-span-1 overflow-hidden rounded-2xl bg-white/5"
                                data-aos="zoom-in"
                                data-aos-delay="500"
                            >
                                <img
                                    src="/images/bailey/bailey5.jpeg"
                                    alt="Bailey 6"
                                    class="h-full w-full object-cover object-center transition-transform duration-700 group-hover:scale-110"
                                />
                                <div
                                    class="absolute inset-0 bg-[#0E84D8]/0 transition-colors duration-500 group-hover:bg-[#0E84D8]/20"
                                ></div>
                            </div>

                            <div
                                class="group relative col-span-1 row-span-1 overflow-hidden rounded-2xl bg-white/5"
                                data-aos="zoom-in"
                                data-aos-delay="600"
                            >
                                <img
                                    src="/images/bailey/bailey6.jpeg"
                                    alt="Bailey 7"
                                    class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-110"
                                />
                                <div
                                    class="absolute inset-0 bg-[#0E84D8]/0 transition-colors duration-500 group-hover:bg-[#0E84D8]/20"
                                ></div>
                            </div>

                            <div
                                class="group relative col-span-1 row-span-1 overflow-hidden rounded-2xl bg-white/5"
                                data-aos="zoom-in"
                                data-aos-delay="700"
                            >
                                <img
                                    src="/images/bailey/bailey8.jpeg"
                                    alt="Bailey 8"
                                    class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-110"
                                />
                                <div
                                    class="absolute inset-0 bg-[#0E84D8]/0 transition-colors duration-500 group-hover:bg-[#0E84D8]/20"
                                ></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Locations -->
        <section id="locations" class="snap-section bg-white py-24 lg:py-32">
            <div class="mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
                <div
                    class="mx-auto mb-20 max-w-2xl text-center"
                    data-aos="fade-up"
                >
                    <h2
                        class="mb-3 text-sm font-bold uppercase tracking-wider text-[#1FA8F0]"
                    >
                        Our Clinics
                    </h2>
                    <h3 class="text-4xl font-bold text-slate-800">
                        Convenient Australian Locations
                    </h3>
                </div>

                <div class="grid items-start gap-12 lg:grid-cols-12">
                    <div
                        class="flex flex-col gap-4 lg:col-span-4"
                        data-aos="fade-right"
                    >
                        <button
                            v-for="clinic in clinics"
                            :key="clinic.id"
                            @click="activeClinicId = clinic.id"
                            :class="[
                                'group w-full rounded-2xl border-2 p-8 text-left transition-all duration-300',
                                activeClinicId === clinic.id
                                    ? 'border-[#0E84D8] bg-[#F3F5F7] shadow-lg'
                                    : 'border-slate-100 bg-white hover:border-[#1FA8F0] hover:bg-[#F3F5F7]',
                            ]"
                        >
                            <div class="mb-3 flex items-center justify-between">
                                <h4 class="text-xl font-bold text-slate-800">
                                    {{ clinic.name }}
                                </h4>
                                <i
                                    :class="[
                                        'fa-solid fa-arrow-right transition-transform',
                                        activeClinicId === clinic.id
                                            ? 'translate-x-1 text-[#0E84D8]'
                                            : 'text-slate-300 group-hover:translate-x-1 group-hover:text-[#1FA8F0]',
                                    ]"
                                ></i>
                            </div>
                            <p
                                class="text-sm font-medium leading-relaxed text-slate-500"
                            >
                                {{ clinic.address }}
                            </p>
                        </button>
                    </div>

                    <div
                        class="rounded-3xl border border-slate-100 bg-white p-6 shadow-xl lg:col-span-8"
                        data-aos="fade-left"
                    >
                        <transition name="fade" mode="out-in">
                            <div :key="activeClinic.id">
                                <div
                                    class="mb-8 flex flex-col items-start justify-between gap-6 sm:flex-row sm:items-center"
                                >
                                    <div>
                                        <h4
                                            class="mb-2 text-2xl font-bold text-slate-800"
                                        >
                                            {{ activeClinic.name }} Clinic
                                        </h4>
                                        <p
                                            class="text-base font-medium text-slate-500"
                                        >
                                            {{ activeClinic.address }}
                                        </p>
                                    </div>
                                    <a
                                        :href="activeClinic.directionsUrl"
                                        target="_blank"
                                        rel="noopener"
                                        class="flex shrink-0 items-center gap-2 rounded-full bg-[#0E84D8] px-8 py-3.5 text-sm font-bold text-white shadow-md transition-colors duration-300 hover:bg-[#1FA8F0]"
                                    >
                                        <i class="fa-solid fa-route"></i>
                                        Get Directions
                                    </a>
                                </div>

                                <div
                                    class="relative h-[300px] overflow-hidden rounded-2xl lg:h-[450px]"
                                >
                                    <iframe
                                        :key="activeClinic.id"
                                        :src="activeClinic.mapEmbedUrl"
                                        class="h-full w-full border-0 bg-slate-100"
                                        :allowfullscreen="true"
                                        loading="lazy"
                                        referrerpolicy="no-referrer-when-downgrade"
                                        title="Google Maps Location"
                                    ></iframe>
                                </div>
                            </div>
                        </transition>
                    </div>
                </div>
            </div>
        </section>

        <!-- Careers Section -->
        <section
            id="careers"
            class="snap-section relative overflow-hidden bg-gradient-to-br from-[#1FA8F0] to-[#0E84D8] py-24 text-white lg:py-32"
        >
            <div class="relative z-10 mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
                <div
                    class="grid items-center gap-16 lg:grid-cols-12"
                    data-aos="fade-up"
                >
                    <div class="lg:col-span-6">
                        <h2
                            class="mb-3 text-sm font-bold uppercase tracking-wider text-[#F3F5F7]"
                        >
                            Careers
                        </h2>
                        <h3 class="mb-8 text-4xl font-bold lg:text-5xl">
                            Join Our Growing Team
                        </h3>
                        <p
                            class="mb-10 max-w-lg text-lg font-medium leading-relaxed text-white/90"
                        >
                            We are continually seeking passionate, meticulous
                            dental professionals to join our practice suites.
                            Build your long-term career with Australia's premier
                            digital orthodontic ecosystem.
                        </p>
                        <div
                            class="space-y-4 text-base font-medium text-white/90"
                        >
                            <p class="flex items-center gap-3">
                                <i
                                    class="fa-solid fa-circle-check text-white"
                                ></i>
                                World-class clinical operating space
                            </p>
                            <p class="flex items-center gap-3">
                                <i
                                    class="fa-solid fa-circle-check text-white"
                                ></i>
                                Continuous precision clinical professional
                                training
                            </p>
                            <p class="flex items-center gap-3">
                                <i
                                    class="fa-solid fa-circle-check text-white"
                                ></i>
                                Cutting-edge 3D diagnostic architecture
                            </p>
                        </div>
                    </div>

                    <div
                        class="flex flex-col justify-center rounded-[2.5rem] bg-white p-10 text-center shadow-2xl sm:p-14 lg:col-span-6"
                    >
                        <div
                            class="mx-auto mb-6 flex h-16 w-16 items-center justify-center rounded-full bg-[#F3F5F7] text-[#0E84D8]"
                        >
                            <i
                                class="fa-solid fa-envelope-open-text text-2xl"
                            ></i>
                        </div>
                        <h4 class="mb-4 text-2xl font-bold text-slate-800">
                            Submit Your Profile
                        </h4>
                        <p class="mb-8 text-base font-medium text-slate-600">
                            Email your CV and introductory letter directly to
                            clinical operations.
                        </p>
                        <a
                            href="mailto:info@brightsmilesortho.com.au"
                            class="inline-block rounded-full bg-[#0E84D8] px-8 py-4 text-sm font-bold text-white shadow-md transition-all duration-300 hover:bg-[#1FA8F0]"
                        >
                            info@brightsmilesortho.com.au
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- FAQ -->
        <section id="faq" class="snap-section bg-white py-24 lg:py-32">
            <div class="mx-auto max-w-3xl px-6 sm:px-8 lg:px-12">
                <div class="mb-16 text-center" data-aos="fade-up">
                    <h3 class="text-4xl font-bold text-slate-800">
                        Frequently Asked Questions
                    </h3>
                </div>

                <div class="space-y-4" data-aos="fade-up" data-aos-delay="100">
                    <div
                        v-for="(faq, index) in faqs"
                        :key="index"
                        class="overflow-hidden rounded-2xl border border-slate-100 bg-[#F3F5F7] transition-all duration-300 hover:border-[#1FA8F0]/30"
                    >
                        <button
                            @click="toggleFaq(index)"
                            class="group flex w-full items-center justify-between px-8 py-6 text-left focus:outline-none"
                        >
                            <span
                                class="text-lg font-bold text-slate-800 transition-colors duration-300 group-hover:text-[#0E84D8]"
                                >{{ faq.question }}</span
                            >
                            <i
                                :class="[
                                    'fa-solid fa-chevron-down text-[#1FA8F0] transition-transform duration-500',
                                    activeFaq === index ? 'rotate-180' : '',
                                ]"
                            ></i>
                        </button>
                        <transition name="accordion">
                            <div
                                v-show="activeFaq === index"
                                class="px-8 pb-6 text-base font-medium leading-relaxed text-slate-600"
                            >
                                {{ faq.answer }}
                            </div>
                        </transition>
                    </div>
                </div>
            </div>
        </section>

        <!-- Booking Section -->
        <section
            id="booking"
            class="snap-section relative overflow-hidden bg-[#F3F5F7] py-24 lg:py-32"
        >
            <div
                class="pointer-events-none absolute inset-0 z-0 h-full w-full overflow-hidden opacity-90"
            >
                <svg
                    class="h-full w-full"
                    viewBox="0 0 1440 800"
                    fill="none"
                    preserveAspectRatio="none"
                >
                    <path
                        d="M0,0 H1440 V200 C1000,700 400,200 0,800 Z"
                        fill="url(#booking-diagonal-gradient)"
                    />
                    <defs>
                        <linearGradient
                            id="booking-diagonal-gradient"
                            x1="0%"
                            y1="0%"
                            x2="100%"
                            y2="100%"
                        >
                            <stop offset="0%" stop-color="#0A4D80" />
                            <stop offset="50%" stop-color="#0E84D8" />
                            <stop offset="100%" stop-color="#58C8F4" />
                        </linearGradient>
                    </defs>
                </svg>
            </div>

            <div
                class="relative z-10 mx-auto max-w-4xl px-6 sm:px-8 lg:px-12"
                data-aos="fade-up"
            >
                <div
                    class="rounded-[2.5rem] bg-white p-10 shadow-xl shadow-slate-200/50 sm:p-16"
                >
                    <div class="mx-auto mb-12 max-w-xl text-center">
                        <h2
                            class="mb-3 text-sm font-bold uppercase tracking-wider text-[#1FA8F0]"
                        >
                            Take the first step
                        </h2>
                        <h3 class="mb-4 text-4xl font-bold text-slate-800">
                            Start Your Journey
                        </h3>
                        <p class="text-base font-medium text-slate-600">
                            Please complete the form below to register.
                        </p>
                    </div>

                    <div v-if="isBookingSubmitted" class="py-12 text-center">
                        <i
                            class="fa-solid fa-circle-check mb-6 text-6xl text-[#0E84D8]"
                        ></i>
                        <h3 class="mb-3 text-2xl font-bold text-slate-800">
                            Registration Complete
                        </h3>
                        <p class="mb-8 text-base font-medium text-slate-600">
                            Our team will be in touch shortly to arrange your
                            appointment.
                        </p>
                        <button
                            @click="resetBooking"
                            class="rounded-full bg-[#F3F5F7] px-6 py-3 text-sm font-bold text-[#0E84D8] hover:bg-slate-200"
                        >
                            Submit Another Request
                        </button>
                    </div>

                    <form
                        v-else
                        ref="formRef"
                        @submit.prevent="submitBooking"
                        class="space-y-5"
                    >
                        <div>
                            <input
                                name="fullName"
                                v-model="formData.fullName"
                                type="text"
                                placeholder="* First & Last Name"
                                class="w-full rounded-2xl border border-slate-200 bg-[#F3F5F7] px-6 py-4 text-base font-medium text-slate-800 outline-none transition-all focus:border-[#0E84D8] focus:bg-white focus:ring-2 focus:ring-[#0E84D8]/20"
                                required
                            />
                        </div>

                        <div>
                            <input
                                name="email"
                                v-model="formData.email"
                                type="email"
                                placeholder="* Email Address"
                                class="w-full rounded-2xl border border-slate-200 bg-[#F3F5F7] px-6 py-4 text-base font-medium text-slate-800 outline-none transition-all focus:border-[#0E84D8] focus:bg-white focus:ring-2 focus:ring-[#0E84D8]/20"
                                required
                            />
                        </div>

                        <div>
                            <input
                                name="phone"
                                v-model="formData.phone"
                                type="tel"
                                placeholder="* Mobile Phone Number"
                                class="w-full rounded-2xl border border-slate-200 bg-[#F3F5F7] px-6 py-4 text-base font-medium text-slate-800 outline-none transition-all focus:border-[#0E84D8] focus:bg-white focus:ring-2 focus:ring-[#0E84D8]/20"
                                required
                            />
                        </div>

                        <div>
                            <select
                                name="location"
                                v-model="formData.location"
                                class="w-full rounded-2xl border border-slate-200 bg-[#F3F5F7] px-6 py-4 text-base font-medium text-slate-600 outline-none transition-all focus:border-[#0E84D8] focus:bg-white focus:ring-2 focus:ring-[#0E84D8]/20"
                                required
                            >
                                <option value="" disabled selected>
                                    - * Select Location -
                                </option>
                                <option value="PERTH">PERTH</option>
                                <option value="PILBARA">PILBARA</option>
                                <option value="SOUTH WEST REGION">
                                    SOUTH WEST REGION
                                </option>
                                <option value="GOLDFIELDS ESPERANCE">
                                    GOLDFIELDS ESPERANCE
                                </option>
                                <option value="PEEL">PEEL</option>
                                <option value="OTHER">OTHER</option>
                            </select>
                        </div>

                        <div>
                            <select
                                name="reason"
                                v-model="formData.reason"
                                class="w-full rounded-2xl border border-slate-200 bg-[#F3F5F7] px-6 py-4 text-base font-medium text-slate-600 outline-none transition-all focus:border-[#0E84D8] focus:bg-white focus:ring-2 focus:ring-[#0E84D8]/20"
                            >
                                <option value="" disabled selected>
                                    - Why do you want to fix your teeth? -
                                </option>
                                <option value="Embarrassed to smile">
                                    I'm embarrassed to show my teeth
                                </option>
                                <option value="Special event">
                                    I need to look my best for a special event
                                </option>
                                <option value="Other">
                                    * Click here to add your own
                                </option>
                            </select>

                            <input
                                v-if="formData.reason === 'Other'"
                                name="customReason"
                                v-model="formData.customReason"
                                type="text"
                                placeholder="Please specify your reason..."
                                class="mt-4 w-full rounded-2xl border border-slate-200 bg-[#F3F5F7] px-6 py-4 text-base font-medium outline-none transition-all focus:border-[#0E84D8] focus:bg-white focus:ring-2 focus:ring-[#0E84D8]/20"
                                required
                            />
                        </div>

                        <div>
                            <textarea
                                name="message"
                                v-model="formData.message"
                                rows="4"
                                placeholder="Any questions or extra details?"
                                class="w-full resize-none rounded-2xl border border-slate-200 bg-[#F3F5F7] px-6 py-4 text-base font-medium outline-none transition-all focus:border-[#0E84D8] focus:bg-white focus:ring-2 focus:ring-[#0E84D8]/20"
                            ></textarea>
                        </div>

                        <button
                            type="submit"
                            :disabled="isSubmitting"
                            class="mt-4 w-full rounded-full bg-[#0E84D8] py-5 text-sm font-bold text-white shadow-lg shadow-[#0E84D8]/20 transition-colors duration-300 hover:bg-[#1FA8F0] disabled:opacity-50"
                        >
                            {{
                                isSubmitting
                                    ? 'Processing...'
                                    : 'Submit Registration'
                            }}
                        </button>
                    </form>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer
            class="snap-section aurora-container relative overflow-hidden bg-[#0A4D80] py-16 text-sm text-white/80"
        >
            <div class="aurora-wave-1"></div>
            <div class="aurora-wave-2"></div>
            <div class="aurora-wave-3"></div>

            <div class="relative z-20 mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
                <div class="mb-16 grid grid-cols-1 gap-12 md:grid-cols-12">
                    <div class="md:col-span-5">
                        <img
                            src="/images/BrightSmiles.png"
                            onerror="
                                this.onerror = null;
                                this.src =
                                    'https://placehold.co/300x80/000000/ffffff?text=Bright+Smiles&font=Montserrat';
                            "
                            alt="Bright Smiles Orthodontics"
                            class="mb-6 h-10 object-contain brightness-0 invert"
                        />
                        <p
                            class="mb-8 max-w-sm font-medium leading-relaxed text-white/80"
                        >
                            A friendly, specialist orthodontic group delivering
                            elite patient outcomes through state-of-the-art
                            digital design.
                        </p>
                        <div class="flex space-x-4">
                            <a
                                href="https://www.instagram.com/brightsmilesorthodontics"
                                target="_blank"
                                class="flex h-10 w-10 items-center justify-center rounded-full bg-white/10 text-lg text-white transition-colors duration-300 hover:bg-white hover:text-[#0E84D8]"
                                aria-label="Instagram"
                                ><i class="fa-brands fa-instagram"></i
                            ></a>
                            <a
                                href="https://www.facebook.com/BrightSmilesOrtho"
                                target="_blank"
                                class="flex h-10 w-10 items-center justify-center rounded-full bg-white/10 text-lg text-white transition-colors duration-300 hover:bg-white hover:text-[#0E84D8]"
                                aria-label="Facebook"
                                ><i class="fa-brands fa-facebook-f"></i
                            ></a>
                        </div>
                    </div>
                    <div class="md:col-span-3 md:col-start-7">
                        <h4 class="mb-6 text-sm font-bold text-white">
                            Navigation
                        </h4>
                        <ul class="space-y-3 font-medium">
                            <li>
                                <a
                                    href="#about"
                                    @click.prevent="scrollToSection('#about')"
                                    class="transition-colors duration-300 hover:text-[#58C8F4]"
                                    >Dr Ben Tai</a
                                >
                            </li>
                            <li>
                                <a
                                    href="#conditions"
                                    @click.prevent="
                                        scrollToSection('#conditions')
                                    "
                                    class="transition-colors duration-300 hover:text-[#58C8F4]"
                                    >Clinical Results</a
                                >
                            </li>
                            <li>
                                <a
                                    href="#technology"
                                    @click.prevent="
                                        scrollToSection('#technology')
                                    "
                                    class="transition-colors duration-300 hover:text-[#58C8F4]"
                                    >Technology</a
                                >
                            </li>
                            <li>
                                <a
                                    href="#locations"
                                    @click.prevent="
                                        scrollToSection('#locations')
                                    "
                                    class="transition-colors duration-300 hover:text-[#58C8F4]"
                                    >Locations</a
                                >
                            </li>
                            <li>
                                <a
                                    href="#careers"
                                    @click.prevent="scrollToSection('#careers')"
                                    class="transition-colors duration-300 hover:text-[#58C8F4]"
                                    >Careers</a
                                >
                            </li>
                            <li>
                                <a
                                    href="#faq"
                                    @click.prevent="scrollToSection('#faq')"
                                    class="transition-colors duration-300 hover:text-[#58C8F4]"
                                    >FAQ</a
                                >
                            </li>
                        </ul>
                    </div>
                    <div class="md:col-span-3">
                        <h4 class="mb-6 text-sm font-bold text-white">
                            Central Clinic
                        </h4>
                        <ul class="space-y-4 font-medium">
                            <li class="flex items-start gap-3">
                                <i
                                    class="fa-solid fa-location-dot mt-1 text-[#58C8F4]"
                                ></i>
                                22 Stirling St, Bunbury WA 6230, Australia
                            </li>
                            <li class="flex items-center gap-3">
                                <i class="fa-solid fa-phone text-[#58C8F4]"></i>
                                +61 8 9721 6888
                            </li>
                            <li class="flex items-center gap-3">
                                <i
                                    class="fa-solid fa-envelope text-[#58C8F4]"
                                ></i>
                                info@brightsmilesortho.com.au
                            </li>
                        </ul>
                    </div>
                </div>
                <div
                    class="flex flex-col items-center justify-between gap-4 border-t border-white/20 pt-8 font-medium text-white/70 sm:flex-row"
                >
                    <p>
                        © 2026 Bright Smiles Orthodontics. All rights reserved.
                    </p>
                    <div class="flex gap-6">
                        <a
                            href="#"
                            class="transition-colors duration-300 hover:text-[#58C8F4]"
                            >Privacy Policy</a
                        >
                        <a
                            href="#"
                            class="transition-colors duration-300 hover:text-[#58C8F4]"
                            >Terms of Service</a
                        >
                    </div>
                </div>
            </div>
        </footer>
    </div>

    <!-- Phone Popup Modal -->
    <transition name="popup-anim">
        <div
            v-if="isPhonePopupOpen"
            class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/40 p-4 backdrop-blur-sm"
        >
            <div
                class="absolute inset-0 cursor-pointer"
                @click="togglePhonePopup"
            ></div>

            <div
                class="popup-content relative z-10 w-full max-w-sm rounded-[2.5rem] bg-white p-8 text-center shadow-2xl"
            >
                <button
                    @click="togglePhonePopup"
                    class="absolute right-6 top-6 text-slate-400 transition-colors hover:text-[#0E84D8]"
                    aria-label="Close"
                >
                    <i class="fa-solid fa-xmark text-2xl"></i>
                </button>

                <div
                    class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-full bg-[#F3F5F7] text-2xl text-[#0E84D8]"
                >
                    <i class="fa-solid fa-phone-volume"></i>
                </div>

                <h3 class="mb-2 text-2xl font-bold text-slate-800">
                    Give Us A Call
                </h3>
                <p class="mb-8 text-sm font-medium text-slate-500">
                    We're here to answer any questions or help you book your
                    consultation.
                </p>

                <a
                    href="tel:+61897216888"
                    class="block w-full rounded-full bg-[#0E84D8] py-4 text-lg font-bold tracking-wide text-white shadow-lg shadow-[#0E84D8]/20 transition-all duration-300 hover:-translate-y-1 hover:bg-[#1FA8F0] hover:shadow-xl hover:shadow-[#1FA8F0]/30"
                >
                    +61 8 9721 6888
                </a>
            </div>
        </div>
    </transition>
</template>

<script setup lang="ts">
import emailjs from '@emailjs/browser';
import { Head, Link } from '@inertiajs/vue3';
import AOS from 'aos';
import Lenis from 'lenis';
import { ref, reactive, onMounted, onUnmounted, computed } from 'vue';
import 'aos/dist/aos.css';

let lenis: Lenis | null = null;
let rafId: number | null = null;
const scrollY = ref(0);
const scrollProgress = ref(0);
const isScrolled = ref(false);

const scrollToSection = (target: string) => {
    if (!lenis) return;

    if (target === '#') {
        lenis.scrollTo(0, {
            duration: 1.4,
            easing: (t: number) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
        });
        return;
    }

    const el = document.querySelector<HTMLElement>(target);
    if (el) {
        lenis.scrollTo(el, {
            offset: -80,
            duration: 1.4,
            easing: (t: number) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
        });
    }
};

const handleMobileNav = (target: string) => {
    isMobileMenuOpen.value = false;
    scrollToSection(target);
};

onMounted(() => {
    lenis = new Lenis({
        lerp: 0.085,
        smoothWheel: true,
        wheelMultiplier: 0.95,
        touchMultiplier: 1.5,
    });

    lenis.on('scroll', (e: { scroll: number; progress: number }) => {
        scrollY.value = e.scroll;
        scrollProgress.value = e.progress;
        isScrolled.value = e.scroll > 40;
    });

    const raf = (time: number) => {
        lenis?.raf(time);
        rafId = requestAnimationFrame(raf);
    };
    rafId = requestAnimationFrame(raf);

    AOS.init({
        once: false,
        mirror: true,
        offset: 60,
        duration: 950,
        easing: 'ease-out-cubic',
    });

    startAutoplay();
    startAboutAutoplay();
});

onUnmounted(() => {
    if (rafId !== null) cancelAnimationFrame(rafId);
    lenis?.destroy();
    clearInterval(autoplayInterval);
    clearInterval(aboutAutoplayInterval);
});

const isMobileMenuOpen = ref(false);
const isPhonePopupOpen = ref(false);
const togglePhonePopup = () => {
    isPhonePopupOpen.value = !isPhonePopupOpen.value;
    if (isPhonePopupOpen.value) {
        lenis?.stop();
    } else {
        lenis?.start();
    }
};
const toggleMenu = () => (isMobileMenuOpen.value = !isMobileMenuOpen.value);

const stats = [
    { number: '20+', label: 'Years Experience' },
    { number: '3,500+', label: 'Smiles Curated' },
    { number: '4.4★', label: 'Google Rating' },
    { number: '100%', label: 'Digital Workflow' },
];

const reasons = [
    {
        title: 'Specialist Orthodontist',
        desc: 'Expertise cultivated through exhaustive post-graduate academic specialization entirely distinct from base dentistry.',
    },
    {
        title: 'Bespoke Structural Plans',
        desc: 'We reject generic treatments. Every configuration is structurally built for your unique anatomical symmetry.',
    },
    {
        title: 'Advanced Digital Systems',
        desc: 'Banish traditional physical paste configurations. We track structures via high-end 3D spatial optics.',
    },
    {
        title: 'Inconspicuous Frameworks',
        desc: 'From completely hidden internal appliances to pristine customized clear aligner structural pathways.',
    },
    {
        title: 'Structured Financial Paths',
        desc: 'Elite cosmetic health infrastructure made accessible. We arrange modular, interest-free configurations.',
    },
    {
        title: 'Intergenerational Focus',
        desc: 'From crucial interceptive early youth support configurations to advanced mature adult treatments.',
    },
];

const conditions = ref([
    {
        id: 1,
        name: 'Dental Crowding',
        description:
            'Occurs when there is insufficient space within the dental arch for teeth to erupt in proper alignment.',
        impacts: [
            'Increases difficulty in maintaining oral hygiene',
            'Higher risk of localized periodontal issues',
            'Uneven wear patterns on enamel surfaces',
        ],
        image: '/images/conditions/DrBen1.jpeg',
    },
    {
        id: 2,
        name: 'Excessive Overbite',
        description:
            'Characterized by the upper anterior teeth extending significantly forward over the lower anterior teeth.',
        impacts: [
            'Increased vulnerability to trauma',
            'Difficulties with functional biting',
            'Can influence speech articulation',
        ],
        image: '/images/conditions/DrBen1.jpeg',
    },
    {
        id: 3,
        name: 'Anterior Underbite',
        description:
            'Presents when the lower jaw extends beyond the upper jaw, causing the lower anterior teeth to occlude in front.',
        impacts: [
            'Can impact chewing and jaw joint function',
            'Asymmetric wear of tooth enamel',
            'Often requires early interceptive correction',
        ],
        image: '/images/conditions/DrBen1.jpeg',
    },
]);
const activeConditionIndex = ref(0);
const activeCondition = computed(
    () => conditions.value[activeConditionIndex.value],
);
const nextCondition = () =>
    (activeConditionIndex.value =
        (activeConditionIndex.value + 1) % conditions.value.length);
const prevCondition = () =>
    (activeConditionIndex.value =
        (activeConditionIndex.value - 1 + conditions.value.length) %
        conditions.value.length);

const currentAboutIndex = ref(0);
let aboutAutoplayInterval: number | undefined;
const aboutImages = ref([
    {
        src: '/images/DrBen/DrBen.jpg',
        fallback:
            'https://images.unsplash.com/photo-1537368910025-700350fe46c7?auto=format&fit=crop&w=800&q=80',
        alt: 'Dr. Tai Reviewing Blueprints',
    },
    {
        src: '/images/DrBen/image.jpg',
        fallback:
            'https://images.unsplash.com/photo-1622253692010-333f2da6031d?auto=format&fit=crop&w=800&q=80',
        alt: 'Dr. Benjamin Tai Portrait',
    },
]);

const startAboutAutoplay = () => {
    aboutAutoplayInterval = window.setInterval(() => {
        currentAboutIndex.value =
            (currentAboutIndex.value + 1) % aboutImages.value.length;
    }, 5000);
};

const technologies = [
    {
        image: '/images/tech/face.jpeg',
        title: 'Face Scan',
        desc: 'Advanced 3D facial mapping to analyze proportions and ensure your new smile perfectly complements your natural aesthetics.',
    },
    {
        image: '/images/tech/model.jpeg',
        title: 'Model Scan',
        desc: 'High-precision digital impressions that eliminate messy putties, providing exact virtual replicas of your teeth for treatment planning.',
    },
    {
        image: '/images/tech/panoramic.jpeg',
        title: 'Panoramic Imaging',
        desc: 'Comprehensive wide-angle x-rays capturing your entire jaw structure, teeth, and roots in a single, continuous panoramic view.',
    },
    {
        image: '/images/tech/cephalometric.jpeg',
        title: 'Cephalometric Imaging',
        desc: 'Detailed profile radiographs used to study the intricate structural relationship between your teeth, jawbone, and facial profile.',
    },
    {
        image: '/images/tech/cbct.jpeg',
        title: '3D CT/CBCT Imaging',
        desc: 'State-of-the-art Cone Beam Computed Tomography offering crystal-clear 3D views of bone density, nerve pathways, and dental roots.',
    },
];

const journeySteps = [
    {
        title: 'Anatomical Analysis',
        desc: 'Engage with Dr. Tai to review facial metrics.',
    },
    {
        title: 'High-Precision Scan',
        desc: 'Execute real-time optical scanning matrices.',
    },
    {
        title: 'Blueprint Review',
        desc: 'Examine your predictive digital timeline.',
    },
    {
        title: 'Correction Journey',
        desc: 'Instantiate corrective structures supported by telemetry.',
    },
];

const testimonials = ref([
    {
        quote: 'Dr. Ben was instrumental throughout the process. He guided me with expert advice and thoroughly explained everything. Thank you for restoring my confidence!',
        name: 'Hellen M.',
        treatment: 'Adult Orthodontics',
    },
    {
        quote: 'Thank you to Ben for the comfortable experience taking my son through his braces. The intricate attention to detail created perfect results.',
        name: 'Ri Ri S.',
        treatment: 'Teen Orthodontics',
    },
    {
        quote: 'Dr Ben Tai is a high-standard professional, I am 3 years post braces removal and I love my smile!',
        name: 'Sevasti S.',
        treatment: 'Comprehensive Braces',
    },
]);
const currentIndex = ref(0);
let autoplayInterval: number | undefined;
const setSlide = (index: number) => {
    currentIndex.value = index;
    resetAutoplay();
};
const startAutoplay = () => {
    autoplayInterval = window.setInterval(() => {
        currentIndex.value =
            (currentIndex.value + 1) % testimonials.value.length;
    }, 7000);
};
const resetAutoplay = () => {
    clearInterval(autoplayInterval);
    startAutoplay();
};

const activeClinicId = ref('bunbury');
const clinics = [
    {
        id: 'bunbury',
        name: 'Bunbury',
        address: '22 Stirling St, Bunbury WA 6230',
        mapEmbedUrl:
            'https://maps.google.com/maps?q=Bright%20Smiles%20Bunbury%20Orthodontic%20Centre,%2022%20Stirling%20St,%20Bunbury%20WA%206230&t=&z=15&ie=UTF8&iwloc=&output=embed',
        directionsUrl:
            'https://www.google.com/maps/dir/?api=1&destination=22+Stirling+St,+Bunbury+WA+6230',
    },
];
const activeClinic = computed(() => {
    return clinics.find((c) => c.id === activeClinicId.value) || clinics[0];
});

const faqs = [
    {
        question: 'Am I too old for orthodontic care?',
        answer: 'Not at all! Structures adapt effectively across any generation. Nearly 30% of our patients are adults.',
    },
    {
        question: 'Will adjustments cause severe discomfort?',
        answer: 'Modern setups utilize light, sequential adjustments. Minor awareness is temporary and passes quickly.',
    },
    {
        question: 'What is the standard timeline?',
        answer: 'Timelines range across 6 to 24 months based on initial conditions and tracking indicators.',
    },
    {
        question: 'Can clear aligners replace standard braces?',
        answer: 'Generally, yes. Dr. Tai specializes in advanced clear aligner mechanics matching your bite vectors.',
    },
];
const activeFaq = ref<number | null>(null);
const toggleFaq = (index: number) =>
    (activeFaq.value = activeFaq.value === index ? null : index);

const isBookingSubmitted = ref(false);
const isSubmitting = ref(false);
const formRef = ref<HTMLFormElement | null>(null);

const formData = reactive({
    fullName: '',
    email: '',
    phone: '',
    location: '',
    reason: '',
    customReason: '',
    message: '',
});

const submitBooking = async () => {
    if (!formRef.value) {
        return;
    }

    isSubmitting.value = true;

    try {
        await emailjs.sendForm(
            'service_6bf3t4r',
            'template_p60lzio',
            formRef.value,
            'LvNdJ86JsuQQ2YBuh',
        );
        isBookingSubmitted.value = true;
    } catch (error) {
        console.error('EmailJS Error:', error);
        alert(
            'There was an issue processing your registration. Please try again.',
        );
    } finally {
        isSubmitting.value = false;
    }
};

const resetBooking = () => {
    Object.keys(formData).forEach((key) => ((formData as any)[key] = ''));
    isBookingSubmitted.value = false;
};
</script>

<style>
@import url('https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,400;0,500;0,600;0,700;1,500&display=swap');

.font-sans {
    font-family: 'Montserrat', sans-serif;
}

/* --- 1-Scroll Section Snap Engine --- */
.snap-container {
    scroll-snap-type: y mandatory;
    scroll-behavior: smooth;
}

.snap-section {
    scroll-snap-align: start;
    scroll-snap-stop: always;
}

/* Lenis Recommended Core CSS */
html.lenis,
html.lenis body {
    height: auto;
}

.lenis.lenis-smooth {
    scroll-behavior: auto !important;
}

.lenis.lenis-smooth [data-lenis-prevent] {
    overscroll-behavior: contain;
}

.lenis.lenis-stopped {
    overflow: hidden;
}

[data-aos] {
    transition-timing-function: cubic-bezier(0.22, 1, 0.36, 1) !important;
}

[data-aos='fade-up'] {
    transform: translate3d(0, 32px, 0);
}

.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.6s cubic-bezier(0.22, 1, 0.36, 1);
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}

.accordion-enter-active,
.accordion-leave-active {
    transition:
        max-height 0.45s cubic-bezier(0.22, 1, 0.36, 1),
        opacity 0.35s ease;
    max-height: 200px;
    overflow: hidden;
}
.accordion-enter-from,
.accordion-leave-to {
    max-height: 0;
    opacity: 0;
}

@keyframes mosaic-pan {
    0% {
        transform: scale(1.05) translate(0%, 0%);
    }
    25% {
        transform: scale(1.1) translate(-1.5%, 1.5%);
    }
    50% {
        transform: scale(1.05) translate(-2%, -1%);
    }
    75% {
        transform: scale(1.1) translate(1.5%, -1.5%);
    }
    100% {
        transform: scale(1.05) translate(0%, 0%);
    }
}

.animate-mosaic-pan {
    animation: mosaic-pan 40s ease-in-out infinite;
}

.aurora-container {
    background: radial-gradient(circle at 50% 50%, #0e84d8 0%, #062c4e 100%);
}

.aurora-wave-1 {
    position: absolute;
    top: -30%;
    left: -20%;
    width: 140%;
    height: 140%;
    background: linear-gradient(
        125deg,
        rgba(88, 200, 244, 0.9) 0%,
        rgba(31, 168, 240, 0.7) 28%,
        rgba(14, 132, 216, 0) 60%
    );
    filter: blur(70px);
    border-radius: 40% 60% 70% 30% / 40% 50% 60% 50%;
    transform: rotate(-18deg) skewX(-10deg);
    animation: auroraFlow1 18s ease-in-out infinite alternate;
    mix-blend-mode: screen;
    pointer-events: none;
}

.aurora-wave-2 {
    position: absolute;
    bottom: -40%;
    right: -20%;
    width: 130%;
    height: 130%;
    background: linear-gradient(
        210deg,
        rgba(255, 255, 255, 0.85) 0%,
        rgba(88, 200, 244, 0.8) 35%,
        rgba(31, 168, 240, 0.2) 65%,
        rgba(14, 132, 216, 0) 80%
    );
    filter: blur(85px);
    border-radius: 60% 40% 30% 70% / 60% 30% 70% 40%;
    transform: rotate(15deg) skewY(8deg);
    animation: auroraFlow2 22s ease-in-out infinite alternate;
    mix-blend-mode: hard-light;
    pointer-events: none;
}

.aurora-wave-3 {
    position: absolute;
    top: 20%;
    left: 15%;
    width: 80%;
    height: 80%;
    background: radial-gradient(
        ellipse at center,
        rgba(243, 245, 247, 0.6) 0%,
        rgba(88, 200, 244, 0.4) 40%,
        rgba(14, 132, 216, 0) 75%
    );
    filter: blur(95px);
    animation: auroraFlow3 14s ease-in-out infinite alternate;
    mix-blend-mode: overlay;
    pointer-events: none;
}

@keyframes auroraFlow1 {
    0% {
        transform: rotate(-18deg) translate(0px, 0px) scale(1);
        border-radius: 40% 60% 70% 30% / 40% 50% 60% 50%;
    }
    100% {
        transform: rotate(-8deg) translate(50px, 40px) scale(1.1);
        border-radius: 60% 30% 50% 50% / 30% 60% 40% 70%;
    }
}

@keyframes auroraFlow2 {
    0% {
        transform: rotate(15deg) translate(0px, 0px) scale(1);
    }
    100% {
        transform: rotate(25deg) translate(-60px, -30px) scale(1.15);
    }
}

@keyframes auroraFlow3 {
    0% {
        transform: scale(0.9) translate(-20px, -20px);
    }
    100% {
        transform: scale(1.15) translate(30px, 20px);
    }
}

.popup-anim-enter-active,
.popup-anim-leave-active {
    transition: opacity 0.3s ease;
}
.popup-anim-enter-active .popup-content {
    transition: transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}
.popup-anim-leave-active .popup-content {
    transition: transform 0.3s ease;
}
.popup-anim-enter-from,
.popup-anim-leave-to {
    opacity: 0;
}
.popup-anim-enter-from .popup-content,
.popup-anim-leave-to .popup-content {
    transform: scale(0.9) translateY(15px);
}
</style>