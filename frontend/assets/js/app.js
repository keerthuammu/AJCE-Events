document.querySelectorAll("[data-toggle-password]").forEach((button) => {
    button.addEventListener("click", () => {
        const input = document.getElementById(button.getAttribute("data-toggle-password"));
        if (!input) {
            return;
        }
        const showing = input.type === "password";
        input.type = showing ? "text" : "password";
        button.innerHTML = showing ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
        button.setAttribute("aria-label", showing ? "Hide password" : "Show password");
    });
});

const password = document.querySelector("[data-password]");
const confirmPassword = document.querySelector("[data-confirm-password]");
const matchHint = document.querySelector("[data-match-hint]");
if (password && confirmPassword && matchHint) {
    const compare = () => {
        if (confirmPassword.value === "") {
            matchHint.textContent = "";
            matchHint.classList.remove("is-bad");
            return;
        }
        const matches = password.value === confirmPassword.value;
        matchHint.textContent = matches ? "Passwords match." : "Passwords do not match.";
        matchHint.classList.toggle("is-bad", !matches);
    };
    password.addEventListener("input", compare);
    confirmPassword.addEventListener("input", compare);
}

const authForm = document.querySelector("[data-auth-form]");
if (authForm) {
    const originInput = authForm.querySelector('input[name="origin"]');

    const applyAuthMode = () => {
        if (!originInput) {
            return;
        }
        const origin = originInput.value;
        document.querySelectorAll("[data-set-origin]").forEach((button) => {
            button.classList.toggle("is-active", button.getAttribute("data-set-origin") === origin);
        });
        document.querySelectorAll("[data-show-for]").forEach((element) => {
            element.hidden = element.getAttribute("data-show-for") !== origin;
        });
    };
    document.querySelectorAll("[data-set-origin]").forEach((button) => {
        button.addEventListener("click", () => {
            originInput.value = button.getAttribute("data-set-origin");
            applyAuthMode();
        });
    });
    applyAuthMode();
}

const registerForm = document.querySelector("[data-register-form]");
if (registerForm) {
    const roleSelect = registerForm.querySelector("[data-role-select]");
    const details = registerForm.querySelector("[data-register-details]");
    const applyRole = () => {
        const role = roleSelect?.value || "";
        if (details) {
            details.hidden = role === "";
        }
        document.querySelectorAll("[data-role-fields]").forEach((group) => {
            const show = role !== "" && group.getAttribute("data-role-fields") === role;
            group.hidden = !show;
            group.querySelectorAll("input, select").forEach((field) => {
                field.disabled = !show;
            });
        });
    };
    roleSelect?.addEventListener("change", applyRole);
    applyRole();
}

document.querySelector("[data-nav-toggle]")?.addEventListener("click", () => {
    document.querySelector("[data-site-links]")?.classList.toggle("is-open");
});

document.querySelector("[data-sidebar-toggle]")?.addEventListener("click", () => {
    document.body.classList.add("sidebar-open");
});
document.querySelector("[data-sidebar-close]")?.addEventListener("click", () => {
    document.body.classList.remove("sidebar-open");
});
document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") {
        document.body.classList.remove("sidebar-open");
        document.querySelector("[data-site-links]")?.classList.remove("is-open");
    }
});

const loginModalForm = document.querySelector("[data-login-modal-form]");
if (loginModalForm) {
    const emailStep = loginModalForm.querySelector('[data-login-step="email"]');
    const passwordStep = loginModalForm.querySelector('[data-login-step="password"]');
    const nextBtn = loginModalForm.querySelector("[data-login-next]");
    const submitBtn = loginModalForm.querySelector("[data-login-submit]");
    const emailInput = loginModalForm.querySelector("#modal_email");
    const passwordInput = loginModalForm.querySelector("#modal_password");

    nextBtn?.addEventListener("click", () => {
        if (!emailInput?.checkValidity()) {
            emailInput?.reportValidity();
            return;
        }
        emailStep.hidden = true;
        passwordStep.hidden = false;
        nextBtn.hidden = true;
        submitBtn.hidden = false;
        passwordInput.required = true;
        passwordInput.focus();
    });

    const modalEl = document.getElementById("loginAccessModal");
    modalEl?.addEventListener("hidden.bs.modal", () => {
        emailStep.hidden = false;
        passwordStep.hidden = true;
        nextBtn.hidden = false;
        submitBtn.hidden = true;
        if (passwordInput) {
            passwordInput.required = false;
            passwordInput.value = "";
        }
    });

    if (new URLSearchParams(window.location.search).get("login") === "1" && modalEl && window.bootstrap) {
        window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
}

(() => {
    const cfg = window.AJCE_AUTH;
    const buttons = document.querySelectorAll("[data-sso-provider]");
    if (!cfg?.firebase?.apiKey || !buttons.length || !window.firebase) {
        return;
    }

    if (!firebase.apps.length) {
        firebase.initializeApp({
            apiKey: cfg.firebase.apiKey,
            authDomain: cfg.firebase.authDomain,
        });
    }
    const auth = firebase.auth();

    const showSsoError = (message) => {
        const host = document.querySelector(".login-access-form") || document.querySelector("[data-auth-form]");
        if (!host) {
            if (message) {
                window.alert(message);
            }
            return;
        }
        let note = host.querySelector("[data-sso-error]");
        if (!message) {
            note?.remove();
            return;
        }
        if (!note) {
            note = document.createElement("p");
            note.className = "sso-error";
            note.setAttribute("data-sso-error", "");
            const ssoRow = host.querySelector(".login-access-sso, .auth-sso");
            (ssoRow?.parentElement || host).appendChild(note);
        }
        note.textContent = message;
    };

    const providerFor = (name) => {
        if (name === "microsoft") {
            const provider = new firebase.auth.OAuthProvider("microsoft.com");
            provider.setCustomParameters({ prompt: "select_account" });
            return provider;
        }
        const provider = new firebase.auth.GoogleAuthProvider();
        provider.setCustomParameters({ prompt: "select_account" });
        return provider;
    };

    buttons.forEach((button) => {
        button.addEventListener("click", async () => {
            const providerName = button.getAttribute("data-sso-provider");
            if (!providerName) {
                return;
            }
            buttons.forEach((item) => {
                item.disabled = true;
            });
            showSsoError("");
            try {
                const result = await auth.signInWithPopup(providerFor(providerName));
                const idToken = await result.user.getIdToken();
                const response = await fetch(cfg.socialLoginUrl, {
                    method: "POST",
                    headers: { "Content-Type": "application/json", Accept: "application/json" },
                    credentials: "same-origin",
                    body: JSON.stringify({
                        idToken,
                        provider: providerName,
                        name: result.user.displayName || "",
                    }),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || !payload.ok) {
                    throw new Error(payload.error || "Social sign-in failed.");
                }
                window.location.href = payload.redirect || "/";
            } catch (error) {
                if (error?.code === "auth/popup-closed-by-user" || error?.code === "auth/cancelled-popup-request") {
                    return;
                }
                showSsoError(error?.message || "Social sign-in failed.");
            } finally {
                buttons.forEach((item) => {
                    item.disabled = false;
                });
            }
        });
    });
})();
