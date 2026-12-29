$(document).ready(function () {

    // GASP Plugins register
    gsap.registerPlugin(ScrollTrigger, ScrollToPlugin);

    const sectionOne = $(".hero_top_content");
    const sectionTwo = $(".hero_bottom_content .hero_image img");
    const sectionOneAnimation = gsap.timeline({
        scrollTrigger: {
            trigger: sectionOne,
            start: "top top",
            end: "bottom bottom-=200px",
            scrub: true,
            toggleActions: "restart pause reverse pause",
            pin: '.hero_area',
        }
    });

    const sectionTwoAnimation = gsap.timeline({
        scrollTrigger: {
            trigger: sectionTwo,
            start: "top-=200px bottom",
            end: "bottom-=150px bottom",
            scrub: true,
            toggleActions: "restart pause reverse pause",
        }
    });

    sectionOneAnimation.fromTo(sectionOne, {
        opacity: 1,
        duration: 1,
        transition: "opacity 2s ease-in-out, scale 2s ease-in-out",
        scale: 1
    }, {
        opacity: 0.1,
        duration: 1,
        scale: 0.8,
        y: 60,
        transition: "opacity 2s ease-in-out, scale 2s ease-in-out, transform 2s ease-in-out",
        position: "relative",
    },);

    sectionTwoAnimation.to(sectionTwo, {
        duration: 1,
        rotationX: 0,
        transition: "rotationX 2s ease-in-out",
        transformOrigin: "bottom",
    });

    let heroTextAnimation = gsap.timeline({ repeat: -1, ease: "power4.inOut" });

    let targets = document.querySelectorAll(".changing_text span");
    let numberOfTargets = targets.length;
    let duration = 1;
    let pause = 3;
    let stagger = duration + pause;
    let repeatDelay = stagger * (numberOfTargets - 1) + pause;

    function initHeroText() {
        gsap.set(".changing_text", { autoAlpha: 1 });
    
        // Create a timeline for the hero text animation
        let heroTextAnimation = gsap.timeline();
    
        heroTextAnimation
            .from(targets, {
                // y: 80,
                duration: duration,
                opacity: 0,
                rotationX: 90,
                // scale: 0.7,
                stagger: {
                    each: stagger,
                    repeat: -1,
                    repeatDelay: repeatDelay
                },
                onUpdate: function() {
                    this.targets().forEach(target => {
                        if (gsap.getProperty(target, "opacity") == 0) {
                            target.classList.add("d-none");
                        } else{
                            target.classList.remove("d-none");
                        }
                    });
                }
            })
            .to(targets, {
                // y: -80,
                duration: duration,
                opacity: 0,
                rotationX: 0,
                // scale: 0.7,
                stagger: {
                    each: stagger,
                    repeat: -1,
                    repeatDelay: repeatDelay
                },
                onUpdate: function() {
                    this.targets().forEach(target => {
                        if (gsap.getProperty(target, "opacity") == 0) {
                            target.classList.add("d-none");
                        } else{
                            target.classList.remove("d-none")
                        }
                    });
                }
            }, stagger);
    }
    
    document.addEventListener("DOMContentLoaded", initHeroText);
    

    initHeroText();

});