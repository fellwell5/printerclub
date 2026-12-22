// $("body").toastbox({ text: "Saved", icon: "checkmark-circle-outline", icon_class: "text-success", position: "center", autoclose: 2000 })
// "text" is HTML, so escape what users typed. A tap closes the message.
(function ($) {
    "use strict";

    $.fn.toastbox = function (options) {
        const { text, icon, icon_class, position, autoclose } = { position: "bottom", autoclose: 4000, ...options };
        if (!text) return this;
        const toast = $("<div>", { class: "toast-note toast-" + position, role: "status" });
        if (icon) toast.append($("<ion-icon>", { name: icon, class: icon_class || "" }));
        toast.append($("<div>").html(text)).appendTo(this);
        const close = () => toast.remove();
        toast.on("click", close);
        requestAnimationFrame(() => toast.addClass("show"));
        if (autoclose) setTimeout(close, autoclose);
        return this;
    };
})(jQuery);
