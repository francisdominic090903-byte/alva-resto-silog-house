**Project Name:** Design of an Alva Resto Promotional Website for Customers/Consumers.<br>
**Designer:** Francis Dominic G. Tenorio<br>**Year&Section:** 3A<br>
**Framework Used:** Tailwind, Flowbite, Fontawesome and SweetAlert<br>
**Short Overview:** This project is a modern, responsive front-end UI/UX promotional website designed for Alva Resto, a 24/7 local dining spot located in San Jose, Antique. The primary goal of this website is to increase the restaurant's online visibility and draw in more customers by providing a welcoming, eye-catching digital experience.<br>
The website focuses strictly on front-end design, intuitive navigation, and an accessible layout, operating without a backend database.

# AI Co-Pilot Log

---

## 1. Generate Content
* **AI Tool Used:** Gemini
* **My Prompt:** Can yu give me a welcome message for a resto website "
* **How I Used it:** The AI give 3 suggestion and i pick the one i liked.

## 2. Genrate Content
* **AI Tool Used:** Grok AI
* **My Prompt:** can you create a story based on my given info: alva was founded in the year 2021, and its location is at  Gen. Fullion St., San Jose, Antique, it serves a freash made dishes and open 24/7"
* **How I Used it:** The provided me this story " Established in 2021 at Gen. Fullion St., San Jose, Antique
                        Alva Resto was born from a simple dream to serve hearty,
                        affordable, and delicious Filipino comfort food 24 hours a day.
                        We specialize in classic Lutong Bahay favorites:
                        Silog meals, Pares, Inasal, and many more. Every dish is prepared
                        fresh with love using traditional recipes passed down through generations.
                        Whether you're a night-shift worker, early riser, or just craving
                        a satisfying meal at any hour, our doors (and kitchen) are always open."

## 3. Adjust Layout
* **AI Tool Used:** Gemini
* **My Prompt:** Can you adjust my NavBar make the home, about, services, gellry and contact close together also can you add a line for indication.
* **How I Used it:** The AI gave me the revised NavBar layout with underline for indication.

## 4. Font and Menu card color hover and Menu tabs
* **AI Tool Used:** Gemini
* **My Prompt:** could you give me a mostly used font for website and perfect color combination for my menu card and tabs
* **How I Used it:** The AI gave me a font family for the website: "font-family: 'Inter', system-ui, sans-serif;" and gave me a inline CSS for my Menu tabs:
        .nav-link.active::after {
                    content: '';
                    position: absolute;
                    bottom: -2px;
                    left: 0;
                    width: 100%;
                    height: 3px;
                    background-color: #f59e0b; /* amber-500 */
                    border-radius: 9999px;
                }

## 5. Fixing my sweetalert notification
* **AI Tool Used:** Gemini
* **My Prompt:** Can you fix my sweetalert not showing the notification
* **How I Used it:** The AI gave me the correct code in order to work my notification and gave me an additional features:

            document.getElementById('feedbackForm').addEventListener('submit', function (event) {
                event.preventDefault();
                Swal.fire({
                    title: 'Message Sent!',
                    text: 'Thank you for your feedback. We will get back to you soon!',
                    icon: 'success',
                    iconColor: '#f59e0b',
                    confirmButtonText: 'Perfect',
                    confirmButtonColor: '#2C1A12',
                    background: '#ffffff',
                    customClass: {
                        popup: 'rounded-3xl',
                        confirmButton: 'rounded-xl px-10 py-3'
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        event.target.reset();
                    }
                });
            });

## 6. Fix Lag
* **AI Tool Used:** Gemini
* **My Prompt:** Why is that when i clicked on my services tab it take a few seconds to load and when i cliked the Silog meal on my Menu tabs its a few second to load and its laggy, what solution should i do?
* **How I Used it:** The AI provide me a solution to fix the issue, the prblem was the AI found a duplicate tailwind and AI provide me a revised for my services.html and add a feature: the AI said "adding loading="lazy" to all your <img> tags. This tells the browser to only load the images when they are actually needed, making the page click instantly.". So i used the suggestion of the AI

## 7. Fix Background picture
* **AI Tool Used:** Gemini
* **My Prompt:** how to put a picture on this section code: "
<!-- HERO -->
        <section class="hero-bg h-screen flex items-center justify-center text-white pt-20">
            <div class="max-w-4xl text-center px-6">
                <h1 class="logo-font text-6xl md:text-7xl font-bold mb-4 tracking-tight">Our Story</h1>
                <p class="text-xl md:text-2xl max-w-2xl mx-auto">Where every plate tells a story of home-cooked Filipino
                    comfort since 2022</p>
            </div>
        </section>" on my about page
* **How I Used it:** The AI gave me a step by step solution to fix the BG image and advice to add an overlay so that the text be visible.

## 8. Fixing footer Layout
* **AI Tool Used:** Gemini
* **My Prompt:** can you fix my footer layout make it so that the logo is beside the "Alva Resto Silog House", like in the image, this is my footer code "
<!-- FOOTER -->
        <footer class="bg-black text-white py-12">
            <div class="max-w-6xl mx-auto px-6 text-center">
                <div class="flex justify-center mb-6">
                    <img src="../images/Alva Logo.webp" class="h-16 w-16 rounded-full border-4 border-amber-400"
                        alt="Alva Resto">
                </div>
                <p class="text-amber-400 font-bold text-xl mb-2">ALVA RESTO SILOG HOUSE</p>
                <p class="text-gray-400">Rodriguez Street, Brgy. 8, San Jose, Antique • Open 24/7</p>
                <p class="mt-8 text-sm text-gray-500">© 2026 Alva Resto Silog House. All Rights Reserved.</p>
            </div>
        </footer>"
* **How I Used it:** The AI give the correct layout for my footer and I paste it on my footer section.