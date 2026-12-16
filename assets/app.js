// Xác nhận xóa và gửi form nhân viên bằng AJAX.
document.addEventListener("submit", async function (event) {
    const form = event.target;
    if (form.dataset.confirm && !confirm(form.dataset.confirm)) {
        event.preventDefault();
        return;
    }
    if (!form.hasAttribute("data-ajax")) return;
    event.preventDefault();
    if (form.dataset.busy) return;

    const content = document.getElementById("content");
    const notice = document.createElement("div");
    notice.className = "notice";
    notice.setAttribute("role", "status");
    notice.textContent = "Đang lưu...";
    content.prepend(notice);
    const buttons = form.querySelectorAll("button");
    form.dataset.busy = "1";
    buttons.forEach(function (button) {
        button.disabled = true;
    });

    try {
        const response = await fetch(form.action, {
            method: "POST",
            body: new FormData(form),
            headers: { "X-Requested-With": "XMLHttpRequest" },
        });
        if (!response.ok)
            throw new Error("Không gửi được yêu cầu. Kiểm tra lại danh sách trước khi thử lại.");
        const result = await response.json();
        if (!result.ok) throw new Error(result.message);

        // Chỉ thay nội dung trang, giữ nguyên menu và thanh tài khoản.
        const page = await fetch(result.url);
        if (!page.ok) throw new Error("Đã lưu. Hãy tải lại trang để xem dữ liệu mới.");
        const html = await page.text();
        const documentNew = new DOMParser().parseFromString(html, "text/html");
        const next = documentNew.getElementById("content");
        if (!next) throw new Error("Đã lưu. Hãy tải lại trang.");
        content.replaceWith(next);
        notice.className = "notice success";
        notice.textContent = result.message;
        next.prepend(notice);
        history.replaceState(null, "", result.url);
        document.title = documentNew.title;
    } catch (error) {
        notice.className = "notice error";
        notice.setAttribute("role", "alert");
        notice.textContent = error.message;
    } finally {
        delete form.dataset.busy;
        buttons.forEach(function (button) {
            button.disabled = false;
        });
    }
});
