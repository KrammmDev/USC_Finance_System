import "./assets/main.css";

import { createApp } from "vue";
import App from "./App.vue";
import router from "./router"; // ✅ idagdag ito
import "./style.css";

createApp(App)
  .use(router) // ✅ idagdag ito
  .mount("#app");
