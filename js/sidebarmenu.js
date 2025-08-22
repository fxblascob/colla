'use strict';
let menuids = ["sidebarmenu1"]; // IDs de los UL principales del menú

function initsidebarmenu() {
    for (let i = 0; i < menuids.length; i++) {
        let ultags = document.getElementById(menuids[i]).getElementsByTagName("ul");
        for (let j = 0; j < ultags.length; j++) {
            let parentA = ultags[j].parentNode.getElementsByTagName("a")[0];
            if (parentA) parentA.className += " subfolderstyle";
            if (ultags[j].parentNode.parentNode.id === menuids[i]) {
                ultags[j].style.left = ultags[j].parentNode.offsetWidth + "px";
            } else if (j > 0) {
                ultags[j].style.left = ultags[j - 1].getElementsByTagName("a")[0].offsetWidth + "px";
            }
            ultags[j].parentNode.onmouseover = function () {
                this.getElementsByTagName("ul")[0].style.display = "block";
            };
            ultags[j].parentNode.onmouseout = function () {
                this.getElementsByTagName("ul")[0].style.display = "none";
            };
        }
        for (let j = ultags.length - 1; j > -1; j--) {
            ultags[j].style.visibility = "visible";
            ultags[j].style.display = "none";
        }
    }
}
window.addEventListener("load", initsidebarmenu);