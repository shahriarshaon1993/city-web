<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { ArrowRight, Lock, Mail } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Welcome Back',
        description: 'Sign in to your Gemcon City workspace',
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();
</script>

<template>
    <Head title="Log in" />

    <div
        v-if="status"
        class="mb-4 text-sm font-medium text-emerald-300"
        role="status"
    >
        {{ status }}
    </div>

    <Form
        v-bind="store.form()"
        :reset-on-success="['password']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-5"
    >
        <div class="grid gap-2">
            <Label for="email" class="sr-only">Email address</Label>
            <div class="relative">
                <Mail
                    class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-[#b8c6e0]"
                    aria-hidden="true"
                />
                <Input
                    id="email"
                    type="email"
                    name="email"
                    required
                    v-focus
                    :tabindex="1"
                    autocomplete="email"
                    placeholder="Email address"
                    class="h-14 rounded-xl pl-12 text-base"
                />
            </div>
            <InputError :message="errors.email" />
        </div>

        <div class="grid gap-2">
            <Label for="password" class="sr-only">Password</Label>
            <div class="relative">
                <Lock
                    class="pointer-events-none absolute top-1/2 left-4 z-10 size-5 -translate-y-1/2 text-[#b8c6e0]"
                    aria-hidden="true"
                />
                <PasswordInput
                    id="password"
                    name="password"
                    required
                    :tabindex="2"
                    autocomplete="current-password"
                    placeholder="Password"
                    class="h-14 rounded-xl pl-12 text-base"
                />
            </div>
            <InputError :message="errors.password" />
        </div>

        <div class="flex items-center justify-between gap-4 text-[0.95rem]">
            <label
                class="flex cursor-pointer items-center gap-3 text-[#e6ecf7]"
            >
                <input
                    type="checkbox"
                    name="remember"
                    :tabindex="3"
                    class="size-5 cursor-pointer rounded-sm accent-[#e5c278]"
                />
                Remember me
            </label>
            <Link
                v-if="canResetPassword"
                :href="request()"
                :tabindex="5"
                class="font-medium text-[#e5c278] underline-offset-4 hover:underline"
            >
                Forgot password?
            </Link>
        </div>

        <Button
            type="submit"
            size="lg"
            :tabindex="4"
            :disabled="processing"
            data-test="login-button"
            class="h-14 w-full rounded-xl bg-[linear-gradient(#f1d68f,#e5c278_45%,#d1a751)] text-[1.05rem] font-semibold text-[#0b1f3f] shadow-[0_10px_30px_-12px_rgba(229,194,120,0.8),inset_0_1px_0_rgba(255,255,255,0.45)] hover:not-disabled:bg-[linear-gradient(#f6dea0,#ecc982_45%,#d8ae5a)]"
        >
            <Spinner v-if="processing" />
            Sign In
            <ArrowRight v-if="!processing" class="size-[18px]" />
        </Button>
    </Form>
</template>
