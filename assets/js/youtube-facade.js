document.addEventListener("DOMContentLoaded", function () {

    document.querySelectorAll(".youtube-facade").forEach(function (facade) {

        facade.addEventListener("click", function () {

            var videoId = this.getAttribute("data-video-id");
            if (!videoId) return;

            var iframe = document.createElement("iframe");
            iframe.className = "embed-responsive-item";
            iframe.src = "https://www.youtube.com/embed/" + videoId + "?autoplay=1&rel=0";
            iframe.allow = "accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture";
            iframe.allowFullscreen = true;
            iframe.setAttribute("title", "YouTube video player");
            iframe.setAttribute("referrerpolicy", "strict-origin-when-cross-origin");

            var wrapper = this.parentNode;
            wrapper.innerHTML = "";
            wrapper.appendChild(iframe);

        });

    });

});
