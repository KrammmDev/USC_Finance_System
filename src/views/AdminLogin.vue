<!-- src/views/AdminLogin.vue -->
<script setup>
import { ref } from "vue";
import { useRouter } from "vue-router";

const router = useRouter();

const username = ref("");
const password = ref("");
const error = ref("");
const isLoading = ref(false);

// Sa AdminLogin.vue, siguraduhing tama ang URL
// Sa AdminLogin.vue, sa login function
const login = async () => {
  isLoading.value = true;
  error.value = "";

  // Magdagdag ng delay para makita ang loading effect (3 seconds)
  await new Promise((resolve) => setTimeout(resolve, 3000));

  try {
    const res = await fetch(
      "http://localhost/usc-membership/backend/admin_login.php",
      {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          username: username.value,
          password: password.value,
        }),
        credentials: "include", // <-- IMPORTANTE ITO!
      },
    );

    const data = await res.json();

    if (data.status === "success") {
      localStorage.setItem("isAuthenticated", "true");
      localStorage.setItem("user", JSON.stringify(data.user));

      // Test kung may session
      await testSession();

      router.push("/dashboard");
    } else {
      error.value = data.message || "Invalid username or password";
      isLoading.value = false; // <-- I-off ang loading pag may error
    }
  } catch (err) {
    console.error("Login error:", err);
    error.value = "Connection error. Please check if XAMPP is running.";
    isLoading.value = false; // <-- I-off ang loading pag may error
  }
};

// Test function para i-check ang session
const testSession = async () => {
  try {
    const res = await fetch(
      "http://localhost/usc-membership/backend/test_session.php",
      {
        credentials: "include",
      },
    );
    const data = await res.json();
    console.log("Session after login:", data);
  } catch (err) {
    console.error("Session test error:", err);
  }
};
</script>

<template>
  <div
    class="min-h-screen flex items-center justify-center bg-gradient-to-br from-green-600 to-emerald-800 relative overflow-hidden font-sans"
  >
    <!-- Animated Background Shapes -->
    <div class="absolute inset-0 overflow-hidden">
      <!-- Shape 1 - Light Green -->
      <div
        class="absolute w-[500px] h-[500px] -top-48 -right-24 bg-green-400/20 rounded-full animate-float"
      ></div>
      <!-- Shape 2 - Emerald -->
      <div
        class="absolute w-[400px] h-[400px] -bottom-32 -left-24 bg-emerald-400/20 rounded-full animate-float animation-delay-5000"
      ></div>
      <!-- Shape 3 - White -->
      <div
        class="absolute w-[300px] h-[300px] top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 bg-white/10 rounded-full animate-float animation-delay-10000"
      ></div>
    </div>

    <!-- Login Card -->
    <div
      class="bg-white rounded-2xl shadow-2xl w-[450px] max-w-[90%] p-10 relative z-10 animate-slide-up border-t-4 border-green-500"
    >
      <!-- Header -->
      <div class="text-center mb-10">
        <!-- Logo Container - Centered -->
        <div class="flex justify-center mb-5">
          <div class="w-32 h-32">
            <!-- USC Logo (University of San Carlos Logo) -->
            <img
              src="/src/assets/USC_LOGO.png"
              alt="USC Logo"
              class="w-full h-full object-contain"
              onerror="
                this.onerror = null;
                this.src =
                  'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0iY3VycmVudENvbG9yIj48cGF0aCBkPSJNMTIgMkM2LjQ4IDIgMiA2LjQ4IDIgMTJzNC40OCAxMCAxMCAxMCAxMC00LjQ4IDEwLTEwUzE3LjUyIDIgMTIgMnptMSAxNWgtMnYtMmgydjJ6bTAtNGgtMlY3aDJ2NnoiLz48L3N2Zz4=';
              "
            />
          </div>
        </div>
        <h2 class="text-3xl font-semibold text-black m-0">Login Portal</h2>
        <p class="text-black/70 mt-2.5 text-sm">
          Welcome back! Please enter your credentials
        </p>
      </div>

      <!-- Login Form -->
      <form @submit.prevent="login" class="mb-7">
        <!-- Username Field -->
        <div class="mb-6">
          <label
            for="username"
            class="block mb-2 text-black font-medium text-sm"
            >Username</label
          >
          <div class="relative flex items-center">
            <svg
              xmlns="http://www.w3.org/2000/svg"
              class="absolute left-4 w-5 h-5 text-black/50"
              fill="none"
              viewBox="0 0 24 24"
              stroke="currentColor"
            >
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"
              />
            </svg>
            <input
              id="username"
              v-model="username"
              type="text"
              placeholder="Enter your username"
              required
              :disabled="isLoading"
              class="w-full pl-12 pr-4 py-4 border-2 border-gray-200 rounded-xl text-base transition-all duration-300 focus:outline-none focus:border-green-500 focus:shadow-[0_0_0_4px_rgba(34,197,94,0.1)] hover:border-green-400 text-black placeholder-black/40 disabled:bg-gray-100 disabled:cursor-not-allowed"
            />
          </div>
        </div>

        <!-- Password Field -->
        <div class="mb-5">
          <label
            for="password"
            class="block mb-2 text-black font-medium text-sm"
            >Password</label
          >
          <div class="relative flex items-center">
            <svg
              xmlns="http://www.w3.org/2000/svg"
              class="absolute left-4 w-5 h-5 text-black/50"
              fill="none"
              viewBox="0 0 24 24"
              stroke="currentColor"
            >
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"
              />
            </svg>
            <input
              id="password"
              v-model="password"
              type="password"
              placeholder="Enter your password"
              required
              :disabled="isLoading"
              class="w-full pl-12 pr-4 py-4 border-2 border-gray-200 rounded-xl text-base transition-all duration-300 focus:outline-none focus:border-green-500 focus:shadow-[0_0_0_4px_rgba(34,197,94,0.1)] hover:border-green-400 text-black placeholder-black/40 disabled:bg-gray-100 disabled:cursor-not-allowed"
            />
          </div>
        </div>

        <!-- Error Message with Transition -->
        <transition
          enter-active-class="transition-opacity duration-300 ease"
          leave-active-class="transition-opacity duration-300 ease"
          enter-from-class="opacity-0"
          leave-to-class="opacity-0"
        >
          <div
            v-if="error"
            class="bg-red-50 border border-red-200 rounded-lg p-3 mb-5 flex items-center gap-2.5 text-red-500 text-sm"
          >
            <svg
              xmlns="http://www.w3.org/2000/svg"
              class="w-[18px] h-[18px] flex-shrink-0"
              fill="none"
              viewBox="0 0 24 24"
              stroke="currentColor"
            >
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
              />
            </svg>
            <span>{{ error }}</span>
          </div>
        </transition>

        <!-- Forgot Password -->
        <div class="text-right mb-6">
          <a
            href="#"
            class="text-black/70 no-underline text-sm font-medium transition-colors duration-300 hover:text-black hover:underline"
          >
            Forgot password?
          </a>
        </div>

        <!-- Login Button with Loading Animation -->
        <button
          type="submit"
          :disabled="isLoading"
          class="w-full py-4 bg-gradient-to-r from-green-500 to-emerald-600 text-white border-none rounded-xl text-base font-semibold cursor-pointer transition-all duration-300 relative overflow-hidden disabled:opacity-60 disabled:cursor-not-allowed hover:-translate-y-0.5 hover:shadow-[0_10px_25px_rgba(34,197,94,0.4)] active:translate-y-0"
        >
          <!-- Default state -->
          <span
            v-if="!isLoading"
            class="flex items-center justify-center gap-2"
          >
            <svg
              xmlns="http://www.w3.org/2000/svg"
              class="w-5 h-5"
              fill="none"
              viewBox="0 0 24 24"
              stroke="currentColor"
            >
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"
              />
            </svg>
            Sign In
          </span>

          <!-- Loading state with longer animation -->
          <span v-else class="flex items-center justify-center gap-3">
            <span
              class="inline-block w-5 h-5 border-3 border-white/30 border-t-white rounded-full animate-spin"
            ></span>
            <span class="animate-pulse">Signing in</span>
            <span class="flex gap-1">
              <span
                class="w-1 h-1 bg-white rounded-full animate-bounce"
                style="animation-delay: 0s"
              ></span>
              <span
                class="w-1 h-1 bg-white rounded-full animate-bounce"
                style="animation-delay: 0.2s"
              ></span>
              <span
                class="w-1 h-1 bg-white rounded-full animate-bounce"
                style="animation-delay: 0.4s"
              ></span>
            </span>
          </span>
        </button>

        <!-- Loading Progress Bar (lalabas lang pag naglo-load) -->
        <div v-if="isLoading" class="mt-4">
          <div class="loading-progress">
            <div class="loading-progress-bar"></div>
          </div>
          <p class="text-center text-xs text-black/50 mt-2">
            Please wait while we verify your credentials...
          </p>
        </div>
      </form>

      <!-- Footer -->
      <div class="text-center border-t border-gray-100 pt-6">
        <p class="text-black/50 text-xs m-0">
          University Student Council - Finance Committee
        </p>
      </div>
    </div>
  </div>
</template>

<style scoped>
/* Custom animations */
@keyframes float {
  0%,
  100% {
    transform: translateY(0) rotate(0deg);
  }
  50% {
    transform: translateY(-50px) rotate(180deg);
  }
}

.animate-float {
  animation: float 20s infinite;
}

.animation-delay-5000 {
  animation-delay: 5s;
}

.animation-delay-10000 {
  animation-delay: 10s;
}

@keyframes slide-up {
  from {
    opacity: 0;
    transform: translateY(30px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.animate-slide-up {
  animation: slide-up 0.5s ease-out;
}

/* Pulse animation for loading text */
@keyframes pulse {
  0%,
  100% {
    opacity: 1;
  }
  50% {
    opacity: 0.5;
  }
}

.animate-pulse {
  animation: pulse 1.5s ease-in-out infinite;
}

/* Bounce animation for dots */
@keyframes bounce {
  0%,
  100% {
    transform: translateY(0);
  }
  50% {
    transform: translateY(-4px);
  }
}

.animate-bounce {
  animation: bounce 1s ease-in-out infinite;
}

/* Loading Progress Bar */
.loading-progress {
  width: 100%;
  height: 4px;
  background: rgba(0, 0, 0, 0.1);
  border-radius: 4px;
  overflow: hidden;
}

.loading-progress-bar {
  height: 100%;
  width: 30%;
  background: linear-gradient(90deg, #22c55e, #10b981);
  border-radius: 4px;
  animation: progress 1.5s ease-in-out infinite;
}

@keyframes progress {
  0% {
    transform: translateX(-100%);
  }
  50% {
    transform: translateX(0);
  }
  100% {
    transform: translateX(100%);
  }
}

/* Ripple effect for button */
button::after {
  content: "";
  position: absolute;
  top: 50%;
  left: 50%;
  width: 5px;
  height: 5px;
  background: rgba(255, 255, 255, 0.5);
  opacity: 0;
  border-radius: 100%;
  transform: scale(1, 1) translate(-50%);
  transform-origin: 50% 50%;
}

button:focus:not(:active)::after {
  animation: ripple 1s ease-out;
}

@keyframes ripple {
  0% {
    transform: scale(0, 0);
    opacity: 0.5;
  }
  100% {
    transform: scale(40, 40);
    opacity: 0;
  }
}

/* Black text for inputs */
input {
  color: black !important;
}

input::placeholder {
  color: rgba(0, 0, 0, 0.4) !important;
}

input:focus {
  caret-color: black;
}

/* Black text for all elements */
h2,
p,
label,
a,
div {
  color: black;
}

/* Adjust opacity for muted text */
.text-black\/70 {
  color: rgba(0, 0, 0, 0.7);
}

.text-black\/50 {
  color: rgba(0, 0, 0, 0.5);
}

.text-black\/40 {
  color: rgba(0, 0, 0, 0.4);
}
</style>
