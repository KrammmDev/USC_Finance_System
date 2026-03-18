import "./assets/main.css";

import { createApp } from "vue";
import App from "./App.vue";
import router from "./router"; // ✅ idagdag ito
import "./style.css";
import "@fortawesome/fontawesome-free/css/all.css";

createApp(App)
  .use(router) // ✅ idagdag ito
  .mount("#app");
