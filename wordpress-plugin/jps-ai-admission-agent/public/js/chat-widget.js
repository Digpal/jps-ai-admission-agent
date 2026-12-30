(function () {
    var config = window.jpsAgentConfig || {};
    var state = {
        language: config.defaultLanguage || "en",
        bootstrap: null,
        sessionId: sessionStorage.getItem("jpsAgentSession") || ""
    };

    if (!state.sessionId) {
        state.sessionId = "jps-" + Math.random().toString(36).slice(2) + Date.now().toString(36);
        sessionStorage.setItem("jpsAgentSession", state.sessionId);
    }

    function t(en, hi) {
        return state.language === "hi" ? hi : en;
    }

    function api(path, options) {
        var headers = { "Content-Type": "application/json" };
        if (config.nonce) {
            headers["X-WP-Nonce"] = config.nonce;
        }
        return fetch((config.restUrl || "/api") + path, Object.assign({ headers: headers }, options || {}))
            .then(function (response) {
                return response.json().then(function (data) {
                    if (!response.ok) {
                        throw new Error(data.message || data.detail || "Request failed");
                    }
                    return data;
                });
            });
    }

    function addMessage(body, role, text, sources) {
        var item = document.createElement("div");
        item.className = "jps-msg " + role;
        item.textContent = text;
        if (sources && sources.length) {
            var source = document.createElement("div");
            source.className = "jps-msg-sources";
            source.textContent = (state.language === "hi" ? "स्रोत: " : "Sources: ") + sources.join("; ");
            item.appendChild(source);
        }
        body.appendChild(item);
        body.scrollTop = body.scrollHeight;
    }

    function quickLabel(item) {
        return state.language === "hi" ? item.hi : item.en;
    }

    function mount(root) {
        if (!root || root.getAttribute("data-ready") === "1") {
            return;
        }
        root.setAttribute("data-ready", "1");

        var launcher = document.createElement("button");
        launcher.className = "jps-chat-launcher";
        launcher.type = "button";
        launcher.textContent = "Admission Help";

        var panel = document.createElement("section");
        panel.className = "jps-chat-panel";
        panel.innerHTML =
            '<div class="jps-chat-header">' +
            "<div><h2>Jaintpur Public School</h2>" +
            '<div class="jps-chat-lang">' +
            '<button type="button" data-lang="en">English</button>' +
            '<button type="button" data-lang="hi">हिन्दी</button>' +
            "</div></div>" +
            '<button type="button" class="jps-chat-close" aria-label="Close">×</button></div>' +
            '<div class="jps-chat-body"></div>' +
            '<div class="jps-quick"></div>' +
            '<form class="jps-chat-form"><input type="text" maxlength="1000" required><button type="submit">Send</button></form>' +
            '<form class="jps-enquiry-form">' +
            '<input name="parent_name" required placeholder="Parent name">' +
            '<input name="student_name" required placeholder="Student name">' +
            '<input name="mobile" required inputmode="tel" autocomplete="tel" placeholder="Mobile number">' +
            '<select name="admission_class" required>' +
            '<option value="">Admission class</option>' +
            "<option>Balvatika 1</option><option>Balvatika 2</option><option>Balvatika 3</option>" +
            "<option>Class I</option><option>Class II</option><option>Class III</option><option>Class IV</option>" +
            "<option>Class V</option><option>Class VI</option><option>Class VII</option><option>Class VIII</option>" +
            "<option>Class IX</option><option>Class X</option><option>Class XI</option>" +
            "</select>" +
            '<select name="preferred_language"><option value="en">English</option><option value="hi">हिन्दी</option></select>' +
            '<textarea name="message" rows="2" placeholder="Message"></textarea>' +
            '<label class="jps-consent"><input type="checkbox" name="consent" required> <span class="jps-consent-text"></span></label>' +
            '<input type="text" name="website" tabindex="-1" autocomplete="off" style="display:none">' +
            '<div class="jps-enquiry-status" hidden></div>' +
            '<div class="jps-enquiry-actions"><button type="button" class="jps-enquiry-cancel"></button><button type="submit"></button></div>' +
            "</form>" +
            '<div class="jps-chat-note"></div>';

        document.body.appendChild(launcher);
        document.body.appendChild(panel);

        var body = panel.querySelector(".jps-chat-body");
        var quick = panel.querySelector(".jps-quick");
        var chatForm = panel.querySelector(".jps-chat-form");
        var enquiryForm = panel.querySelector(".jps-enquiry-form");
        var note = panel.querySelector(".jps-chat-note");
        var input = chatForm.querySelector("input");

        function refreshChrome() {
            launcher.textContent = t("Admission Help", "प्रवेश सहायता");
            input.placeholder = t("Ask an admission question", "प्रवेश से जुड़ा प्रश्न पूछें");
            chatForm.querySelector("button").textContent = t("Send", "भेजें");
            note.textContent = t(
                "Answers use verified school information only. Fees and dates are not guessed.",
                "उत्तर केवल पुष्ट स्कूल जानकारी पर आधारित हैं। शुल्क और तिथियों का अनुमान नहीं लगाया जाता।"
            );
            enquiryForm.querySelector(".jps-consent-text").textContent = t(
                "I consent to the school storing this enquiry.",
                "मैं स्कूल द्वारा इस पूछताछ को सहेजने की सहमति देता/देती हूँ।"
            );
            enquiryForm.querySelector(".jps-enquiry-cancel").textContent = t("Cancel", "रद्द करें");
            enquiryForm.querySelector('button[type="submit"]').textContent = t("Submit enquiry", "पूछताछ भेजें");
            panel.querySelectorAll(".jps-chat-lang button").forEach(function (button) {
                button.classList.toggle("is-active", button.getAttribute("data-lang") === state.language);
            });
            enquiryForm.querySelector('[name="preferred_language"]').value = state.language;
            if (state.bootstrap) {
                quick.innerHTML = "";
                state.bootstrap.quick_questions.forEach(function (item) {
                    var button = document.createElement("button");
                    button.type = "button";
                    button.textContent = quickLabel(item);
                    button.addEventListener("click", function () {
                        if (item.id === "enquiry") {
                            setEnquiryOpen(true);
                        }
                        sendQuestion(quickLabel(item));
                    });
                    quick.appendChild(button);
                });
            }
        }

        function setEnquiryStatus(text, isError) {
            var status = enquiryForm.querySelector(".jps-enquiry-status");
            if (!status) {
                return;
            }
            status.hidden = !text;
            status.textContent = text || "";
            status.classList.toggle("is-error", !!isError);
        }

        function setEnquiryOpen(open) {
            enquiryForm.classList.toggle("is-open", open);
            panel.classList.toggle("enquiry-open", open);
            if (open) {
                enquiryForm.scrollTop = 0;
                setEnquiryStatus("", false);
            }
        }

        function sendQuestion(text) {
            addMessage(body, "user", text);
            api("/chat", {
                method: "POST",
                body: JSON.stringify({ message: text, language: state.language, session_id: state.sessionId })
            }).then(function (data) {
                addMessage(body, "bot", data.answer, data.sources || []);
                if (data.open_enquiry) {
                    setEnquiryOpen(true);
                }
            }).catch(function (error) {
                addMessage(body, "bot", error.message);
            });
        }

        function setOpen(open) {
            panel.classList.toggle("is-open", open);
            launcher.classList.toggle("is-hidden", open);
            launcher.setAttribute("aria-expanded", open ? "true" : "false");
            document.body.classList.toggle("jps-chat-open", open);
        }

        launcher.addEventListener("click", function () {
            setOpen(!panel.classList.contains("is-open"));
        });

        panel.querySelector(".jps-chat-close").addEventListener("click", function () {
            setOpen(false);
        });

        enquiryForm.querySelector(".jps-enquiry-cancel").addEventListener("click", function () {
            setEnquiryOpen(false);
        });

        panel.querySelectorAll(".jps-chat-lang button").forEach(function (button) {
            button.addEventListener("click", function () {
                state.language = button.getAttribute("data-lang");
                refreshChrome();
                if (state.bootstrap) {
                    addMessage(body, "bot", state.bootstrap.welcome[state.language]);
                }
            });
        });

        chatForm.addEventListener("submit", function (event) {
            event.preventDefault();
            var text = input.value.trim();
            if (!text) {
                return;
            }
            input.value = "";
            sendQuestion(text);
        });

        enquiryForm.addEventListener("submit", function (event) {
            event.preventDefault();
            var submitButton = enquiryForm.querySelector('button[type="submit"]');
            if (submitButton.disabled) {
                return;
            }
            var formData = new FormData(enquiryForm);
            submitButton.disabled = true;
            setEnquiryStatus(t("Sending enquiry...", "पूछताछ भेजी जा रही है..."), false);
            api("/enquiry", {
                method: "POST",
                body: JSON.stringify({
                    parent_name: formData.get("parent_name"),
                    student_name: formData.get("student_name"),
                    mobile: formData.get("mobile"),
                    admission_class: formData.get("admission_class"),
                    preferred_language: formData.get("preferred_language") || state.language,
                    message: formData.get("message"),
                    consent: enquiryForm.querySelector('[name="consent"]').checked,
                    website: formData.get("website")
                })
            }).then(function (data) {
                addMessage(body, "bot", data.message);
                enquiryForm.reset();
                setEnquiryOpen(false);
            }).catch(function (error) {
                setEnquiryStatus(error.message, true);
                addMessage(body, "bot", error.message);
            }).then(function () {
                submitButton.disabled = false;
            });
        });

        api("/bootstrap").then(function (data) {
            state.bootstrap = data;
            refreshChrome();
            addMessage(body, "bot", data.welcome[state.language]);
        }).catch(function () {
            refreshChrome();
            addMessage(body, "bot", t("The admission assistant is unavailable right now.", "प्रवेश सहायक अभी उपलब्ध नहीं है।"));
        });
    }

    document.addEventListener("DOMContentLoaded", function () {
        var roots = document.querySelectorAll("[data-jps-chat]");
        if (!roots.length) {
            var fallback = document.createElement("div");
            fallback.id = "jps-admission-chat-root";
            fallback.setAttribute("data-jps-chat", "1");
            document.body.appendChild(fallback);
            roots = [fallback];
        }
        mount(roots[0]);
    });
})();
