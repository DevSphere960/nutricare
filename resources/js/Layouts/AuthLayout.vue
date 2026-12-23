<script setup>
import { Head } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import Toasts from '@/Components/Toasts.vue';
defineProps({ title: String });
</script>

<template>
    <Head :title="title" />
    <div class="grid min-h-screen lg:grid-cols-[1.05fr_1fr]">
        <section class="relative hidden overflow-hidden sidebar text-white lg:flex lg:flex-col lg:justify-between lg:p-12">
            <div aria-hidden="true" class="drift pointer-events-none absolute -bottom-40 -left-32 size-[520px] rounded-full bg-[#4FBF83]/25 blur-3xl" />
            <svg class="pointer-events-none absolute -right-24 -top-24 opacity-[.13]" width="560" height="560" viewBox="0 0 200 200" fill="none" stroke="#A7D7B5" stroke-width=".6">
                <circle v-for="i in 9" :key="i" cx="100" cy="100" :r="i * 11" />
            </svg>
            <div class="relative flex items-center gap-2.5">
                <span class="grid size-12 place-items-center rounded-[14px] bg-white/15 ring-1 ring-white/25"><Icon name="leaf" :size="25" :stroke="2" /></span>
                <span class="text-[22px] font-bold tracking-[-0.02em]">NutriCare</span>
            </div>
            <div class="rise relative max-w-[500px]">
                <p class="text-[17px] font-semibold text-[#A8E0BF]">Clinic workspace</p>
                <h1 class="mt-4 text-[40px] font-semibold leading-[1.1] tracking-[-0.03em]">Every Plate, Measured Against the Plan You Set.</h1>
                <p class="mt-5 text-[18px] leading-relaxed text-white/65">Meal-level goals, green / yellow / red feedback in your patients' app, and weekly signals that tell you who needs a call.</p>
                <div class="mt-10 grid grid-cols-3 gap-3 text-[15.5px]">
                    <div class="rounded-[14px] border border-white/15 bg-white/[.07] p-4 backdrop-blur-sm"><span class="dot mr-1.5 bg-[#4ADE80]" />Green<p class="num mt-2 text-[23px] font-semibold">≤105%</p><p class="text-white/50">of meal target</p></div>
                    <div class="rounded-[14px] border border-white/15 bg-white/[.07] p-4 backdrop-blur-sm"><span class="dot mr-1.5 bg-[#FBBF24]" />Yellow<p class="num mt-2 text-[23px] font-semibold">≤120%</p><p class="text-white/50">small overshoot</p></div>
                    <div class="rounded-[14px] border border-white/15 bg-white/[.07] p-4 backdrop-blur-sm"><span class="dot mr-1.5 bg-[#F87171]" />Red<p class="num mt-2 text-[23px] font-semibold">&gt;120%</p><p class="text-white/50">or excluded food</p></div>
                </div>
            </div>
            <p class="relative text-[15.5px] text-white/40">© {{ new Date().getFullYear() }} NutriCare · For licensed clinicians</p>
        </section>
        <section class="flex items-center justify-center px-6 py-12">
            <div class="rise w-full max-w-[420px]"><slot /></div>
        </section>
        <Toasts />
    </div>
</template>
