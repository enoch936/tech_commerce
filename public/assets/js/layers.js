/* ============ LAYERS ============ */
function open(id){$(id).classList.add("open");document.body.style.overflow="hidden"}
function close(id){$(id).classList.remove("open");if(!$$(".layer.open").length&&!$("proc").classList.contains("open"))document.body.style.overflow=""}
function closeAll(){$$(".layer.open").forEach(l=>l.classList.remove("open"));document.body.style.overflow=""}