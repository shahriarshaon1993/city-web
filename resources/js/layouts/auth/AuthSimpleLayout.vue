<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CloudUpload, ShieldCheck, Users } from '@lucide/vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();

const features = [
    {
        icon: ShieldCheck,
        title: 'Enterprise Security',
        text: 'Your data is safe',
    },
    {
        icon: Users,
        title: 'Role-based Access',
        text: 'Right access, right people',
    },
    {
        icon: CloudUpload,
        title: 'Reliable & Scalable',
        text: 'Built for long-term growth',
    },
];
</script>

<template>
    <div class="flex h-dvh w-full overflow-hidden bg-[#031c3c] text-white">
        <!-- Brand panel: the artwork carries the navy/gold curve on its right edge. -->
        <aside
            class="relative hidden aspect-[860/923] h-full max-w-[55%] shrink-0 bg-white lg:block"
        >
            <img
                src="/images/auth/architecture.webp"
                alt=""
                width="860"
                height="923"
                fetchpriority="high"
                class="absolute inset-0 size-full object-cover object-right-bottom"
            />
            <div class="relative z-10 box-content w-[58%] pt-[5.5vh] pl-[32%]">
                <Link :href="home()" class="block">
                    <img
                        src="/images/auth/logo.png"
                        alt="Gemcon City Limited"
                        width="600"
                        height="146"
                        class="h-auto w-[80%]"
                    />
                </Link>
                <div
                    class="mt-4 h-px w-3/5 bg-[linear-gradient(90deg,#e5c278,transparent)]"
                />
                <p
                    class="mt-[3vh] text-[clamp(1.75rem,2.6vw,2.4rem)] leading-tight font-bold text-[#0d2347]"
                >
                    Gemcon City ERP
                </p>
                <p class="mt-2 text-lg text-[#25395f]">
                    Integrated Real Estate Development Platform
                </p>
                <p
                    class="mt-4 max-w-80 text-[0.95rem] leading-relaxed text-[#25395f]"
                >
                    A unified, secure and intelligent system to manage land,
                    projects, properties, sales and operations — end to end.
                </p>
            </div>
        </aside>

        <main
            class="relative flex min-w-0 flex-1 flex-col overflow-y-auto bg-[radial-gradient(at_70%_20%,rgba(28,64,120,0.35),transparent_60%),linear-gradient(#052142,#031c3c_55%,#011a38)] px-5 py-6 sm:px-10 sm:py-10"
        >
            <img
                src="/images/auth/skyline.webp"
                alt=""
                width="470"
                height="96"
                class="pointer-events-none absolute bottom-6 left-1/2 hidden w-[470px] -translate-x-1/2 opacity-60 lg:block"
            />

            <div class="relative z-10 m-auto w-full max-w-[620px]">
                <!-- Mobile: the brand panel is hidden, so the logo sits above the card. -->
                <Link
                    :href="home()"
                    class="mx-auto mb-5 block w-44 rounded-xl bg-white px-4 py-3 lg:hidden"
                >
                    <img
                        src="/images/auth/logo.png"
                        alt="Gemcon City Limited"
                        width="600"
                        height="146"
                        class="h-auto w-full"
                    />
                </Link>

                <div
                    class="auth-navy rounded-[30px] border border-[#e5c278]/20 bg-[linear-gradient(160deg,rgba(20,50,92,0.72),rgba(8,32,66,0.78))] p-6 shadow-[0_30px_80px_-30px_rgba(0,0,0,0.75),inset_0_1px_0_rgba(255,255,255,0.06)] backdrop-blur-[10px] sm:p-10 lg:px-14 lg:py-10"
                >
                    <h1
                        class="text-[2rem] leading-tight font-bold sm:text-[2.5rem]"
                    >
                        {{ title }}
                    </h1>
                    <p class="mt-2 text-base text-[#c3cee3] sm:text-lg">
                        {{ description }}
                    </p>

                    <div class="mt-7 sm:mt-9">
                        <slot />
                    </div>

                    <ul
                        class="mt-8 hidden grid-cols-3 border-t border-white/10 pt-7 [@media(min-height:720px)]:grid"
                    >
                        <li
                            v-for="feature in features"
                            :key="feature.title"
                            class="flex flex-col items-center px-1 text-center not-first:border-l not-first:border-white/10"
                        >
                            <component
                                :is="feature.icon"
                                class="size-7 text-[#e5c278]"
                                aria-hidden="true"
                            />
                            <span class="mt-3 text-[0.95rem] font-medium">
                                {{ feature.title }}
                            </span>
                            <span class="mt-1 text-[0.75rem] text-[#9fb0cf]">
                                {{ feature.text }}
                            </span>
                        </li>
                    </ul>
                </div>
            </div>
        </main>
    </div>
</template>
