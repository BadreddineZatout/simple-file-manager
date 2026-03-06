<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { register } from '../api'
import { setAuth } from '../stores/auth'

const router = useRouter()
const name = ref('')
const email = ref('')
const password = ref('')
const error = ref('')
const loading = ref(false)

async function submit() {
  error.value = ''
  loading.value = true
  try {
    const { data } = await register(name.value, email.value, password.value)
    setAuth(data.token, data.user)
    router.push('/')
  } catch (e: any) {
    const errors = e.response?.data?.errors
    error.value = errors
      ? Object.values(errors).flat().join(' ')
      : (e.response?.data?.message ?? 'Registration failed.')
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="min-h-screen bg-zinc-950 flex items-center justify-center p-6">
    <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-10 w-full max-w-md">
      <h1 class="text-2xl font-bold text-white mb-8 text-center">Create Account</h1>

      <form @submit.prevent="submit" class="flex flex-col gap-5">
        <div class="flex flex-col gap-1.5">
          <label class="text-sm text-zinc-400">Name</label>
          <input
            v-model="name"
            type="text"
            required
            autocomplete="name"
            placeholder="Your name"
            class="bg-zinc-950 border border-zinc-700 rounded-lg px-3 py-2.5 text-white text-sm outline-none focus:border-indigo-500 transition-colors placeholder:text-zinc-600"
          />
        </div>

        <div class="flex flex-col gap-1.5">
          <label class="text-sm text-zinc-400">Email</label>
          <input
            v-model="email"
            type="email"
            required
            autocomplete="email"
            placeholder="you@example.com"
            class="bg-zinc-950 border border-zinc-700 rounded-lg px-3 py-2.5 text-white text-sm outline-none focus:border-indigo-500 transition-colors placeholder:text-zinc-600"
          />
        </div>

        <div class="flex flex-col gap-1.5">
          <label class="text-sm text-zinc-400">Password</label>
          <input
            v-model="password"
            type="password"
            required
            autocomplete="new-password"
            placeholder="Min. 8 characters"
            minlength="8"
            class="bg-zinc-950 border border-zinc-700 rounded-lg px-3 py-2.5 text-white text-sm outline-none focus:border-indigo-500 transition-colors placeholder:text-zinc-600"
          />
        </div>

        <p v-if="error" class="text-red-400 text-sm">{{ error }}</p>

        <button
          type="submit"
          :disabled="loading"
          class="w-full bg-indigo-600 hover:bg-indigo-500 disabled:opacity-50 disabled:cursor-not-allowed text-white font-medium py-2.5 rounded-lg transition-colors mt-1 cursor-pointer"
        >
          {{ loading ? 'Creating account…' : 'Register' }}
        </button>
      </form>

      <p class="text-center text-sm text-zinc-500 mt-6">
        Already have an account?
        <router-link to="/login" class="text-indigo-400 hover:text-indigo-300 transition-colors">Sign in</router-link>
      </p>
    </div>
  </div>
</template>
