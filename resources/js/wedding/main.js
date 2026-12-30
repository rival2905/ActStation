const pass = document.querySelector('#wedding-pass')
if (pass) {
    import('qrcode-generator').then(({ default: qr }) => {
        const code = qr(0, 'M')
        code.addData(pass.dataset.code)
        code.make()
        const image = new Image()
        image.src = code.createDataURL(6, 24)
        image.alt = 'QR masuk undangan pribadi'
        pass.replaceChildren(image)
    })
}
const root = document.querySelector('#wedding-app')
if (root) {
    Promise.all([import('vue'), import('./Planner.vue')]).then(([{ createApp }, { default: Planner }]) => {
        createApp(Planner, { admin: root.dataset.admin === '1', id: root.dataset.wedding }).mount(root)
    })
}
