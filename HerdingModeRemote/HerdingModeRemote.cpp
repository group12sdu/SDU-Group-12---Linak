#include <stdio.h>
#include "pico/stdlib.h"
#include <iostream>
#include <vector>
extern "C"{
#include "./Network/example_http_client_util.h"
}

#include "./Network/wifi_module.h"
namespace nw = network;

#include "./Software/HerdingMode.h"
#include "./Software/Menu.h"
#include "./Software/RequestInitializer.h"
namespace sw = software;

#include "./Hardware/button.h"
#include "./Hardware/button_isr.h"
#include "./Hardware/feedback.h"
#include "./Hardware/display.h"
#include "./Hardware/led.h"
#include "./Hardware/potentiometer.h"
namespace hw = hardware;
#include "./Hardware/hardware_constants.h"
namespace hwc = hardware_constants;

namespace{
    volatile bool pending{false};
}

void hw::button_isr(uint gpio, std::uint32_t events){
    if (gpio != hwc::BUTTON_PIN || (events & GPIO_IRQ_EDGE_RISE) == 0u)
    {
        return;
    }
    
    if(!pending)
    {pending = true;}
    
    std::cout << "button pressed\n";
    return;
}   

int main()
{
    stdio_init_all();
    
    hw::Button{};
    hw::Feedback{};
    hw::Display{};
    hw::led{};
    hw::Potentiometer{};
    
    EXAMPLE_HTTP_REQUEST_T cleaning_up_req{};
    EXAMPLE_HTTP_REQUEST_T cleaning_down_req{};
    EXAMPLE_HTTP_REQUEST_T presentation_req{};

    std::string cleaning_up_url;
    std::string cleaning_down_url;
    std::string presentation_url;

    sw::InitializeRequest(
        cleaning_up_req,
        cleaning_up_url,
        "cleaning_up",
        ROOM
    );

    sw::InitializeRequest(
        cleaning_down_req,
        cleaning_down_url,
        "cleaning_down",
        ROOM
    );

    sw::InitializeRequest(
        presentation_req,
        presentation_url,
        "presentation",
        ROOM
    );
    
    std::vector<sw::HerdingMode> modes{
        {"cleaning_up", cleaning_up_req, "Cleaning H"}, 
        {"cleaning_down", cleaning_down_req, "Cleaning L"}, 
        {"presentation", presentation_req, "Presentation"}
    };
    
    nw::WifiModule wifi_module{};
    if(wifi_module.Connect())
    {hw::Feedback::Good(); std::cout << "Connected to the network\n";}
    else
    {hw::Feedback::Bad(); std::cout << "Failed Connection to the network\n";}

    sw::Menu menu(modes);

    while (true) {
        menu.ShowOptions();
        if(pending){
            hw::led::toggle();
            hw::Display::clear();
            hw::Display::show();
            menu.Select(wifi_module);
            pending = false;
            hw::led::toggle();
            continue;
        }
        sleep_ms(200);
    }
}
