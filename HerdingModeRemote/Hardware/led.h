#ifndef LED_H
#define LED_H
namespace hardware{
    class led{
        public:
            led();
            ~led() = default;
            static void toggle();
    };
}
#endif